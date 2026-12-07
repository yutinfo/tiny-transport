<?php

namespace App\Http\Controllers;

use App\Models\Amphure;
use App\Models\District;
use App\Models\Province;
use App\Services\ActivityLogger;
use App\Services\OrderCreationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class OrderImportController extends Controller
{
    private const MAX_ROWS = 500;

    private const REQUIRED_HEADERS = [
        'receive_name',
        'receive_mobile',
        'receive_address',
        'province',
        'district',
        'subdistrict',
        'zip_code',
        'parcel_description',
        'parcel_price',
        'payment_type',
    ];

    /** @var array<string, ?Province> */
    private array $provinceCache = [];

    /** @var array<string, ?Amphure> */
    private array $amphureCache = [];

    /** @var array<string, ?District> */
    private array $districtCache = [];

    public function __construct(
        private readonly OrderCreationService $orderCreationService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    public function create()
    {
        return view('admin.order.import');
    }

    public function template(): Response
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::REQUIRED_HEADERS, ',', '"', '');
        fputcsv($handle, [
            'สมชาย ใจดี',
            '081-234-5678',
            '123 ถนนราชดำเนิน',
            'กรุงเทพมหานคร',
            'เขตพระนคร',
            'พระบรมมหาราชวัง',
            '10200',
            'เสื้อผ้า 1 กล่อง',
            '150.00',
            'immediately',
        ], ',', '"', '');
        fputcsv($handle, [
            'สมหญิง รักดี',
            '089-876-5432',
            '45/6 หมู่ 2',
            'เชียงใหม่',
            'เมืองเชียงใหม่',
            'ศรีภูมิ',
            '50200',
            'เอกสาร 1 ซอง',
            '80.00',
            'on_delivery',
        ], ',', '"', '');

        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="order-import-template.csv"',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->validateRequest($request);

        $uploadedFile = $request->file('file');
        $realPath = $uploadedFile ? $uploadedFile->getRealPath() : false;

        if (! $realPath || ! is_readable($realPath)) {
            return redirect()
                ->back()
                ->withErrors(['file' => ['ไม่สามารถอ่านไฟล์ที่อัปโหลดได้']])
                ->withInput($request->except('file'));
        }

        [$receivers, $errors] = $this->parseAndValidateCsv($realPath);

        if ($errors !== []) {
            return redirect()
                ->back()
                ->withErrors(['file' => $errors])
                ->withInput($request->except('file'));
        }

        $sender = $this->resolveSenderPayload($request);
        $dataArray = $this->orderCreationService->buildOrderPayload($sender, $receivers);
        $order = $this->orderCreationService->createOrder($dataArray);

        $receiverCount = count($receivers);

        $this->activityLogger->log(
            'order.imported',
            $order,
            [],
            [
                'code' => $order->code,
                'receiver_count' => $receiverCount,
                'parcel_total' => (float) $order->parcel_total,
            ],
            'นำเข้าออเดอร์จาก CSV ' . $order->code . ' (' . $receiverCount . ' รายการ)'
        );

        return redirect()
            ->route('admin.orders.edit', ['id' => $order->id])
            ->with('success', "นำเข้า {$receiverCount} รายการสำเร็จ");
    }

    private function validateRequest(Request $request): void
    {
        $validator = Validator::make($request->all(), [
            'sender_name' => ['required', 'string', 'max:100'],
            'sender_mobile' => ['required', 'string', 'max:20', 'regex:/^[\d\s()+-]+$/'],
            'sender_address' => ['nullable', 'string', 'max:500'],
            'sender_province' => ['nullable', 'integer'],
            'sender_amphure' => ['nullable', 'integer'],
            'sender_district' => ['nullable', 'integer'],
            'sender_province_text' => ['nullable', 'string', 'max:100'],
            'sender_amphure_text' => ['nullable', 'string', 'max:100'],
            'sender_district_text' => ['nullable', 'string', 'max:100'],
            'sender_zip_code' => ['nullable', 'digits_between:5,10'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'required' => ':attribute จำเป็นต้องกรอก',
            'regex' => ':attribute รูปแบบไม่ถูกต้อง',
            'max' => ':attribute ยาวเกินไป',
            'digits_between' => ':attribute รูปแบบไม่ถูกต้อง',
            'file' => ':attribute ต้องเป็นไฟล์ที่ถูกต้อง',
            'mimes' => ':attribute ต้องเป็นไฟล์ CSV เท่านั้น',
            'file.max' => 'ไฟล์ CSV ต้องมีขนาดไม่เกิน 2 MB',
        ], [
            'sender_name' => 'ชื่อ-นามสกุลผู้ฝาก',
            'sender_mobile' => 'เบอร์โทรศัพท์ผู้ฝาก',
            'sender_address' => 'ที่อยู่ผู้ฝาก',
            'sender_zip_code' => 'รหัสไปรษณีย์ผู้ฝาก',
            'file' => 'ไฟล์ CSV',
        ]);

        $validator->after(function ($validator) use ($request) {
            if (filled($request->input('sender_mobile')) && ! preg_match('/^\d{9,10}$/', $this->orderCreationService->normalizeMobile($request->input('sender_mobile')))) {
                $validator->errors()->add('sender_mobile', 'เบอร์โทรศัพท์ผู้ฝาก รูปแบบไม่ถูกต้อง');
            }
        });

        $validator->validate();
    }

    private function resolveSenderPayload(Request $request): array
    {
        $sender = $request->only([
            'sender_name',
            'sender_mobile',
            'sender_address',
            'sender_province',
            'sender_amphure',
            'sender_district',
            'sender_province_text',
            'sender_amphure_text',
            'sender_district_text',
            'sender_zip_code',
        ]);

        if (filled($sender['sender_province'] ?? null) && blank($sender['sender_province_text'] ?? null)) {
            $sender['sender_province_text'] = Province::find((int) $sender['sender_province'])?->name_th ?? '';
        }

        if (filled($sender['sender_amphure'] ?? null) && blank($sender['sender_amphure_text'] ?? null)) {
            $sender['sender_amphure_text'] = Amphure::find((int) $sender['sender_amphure'])?->name_th ?? '';
        }

        if (filled($sender['sender_district'] ?? null) && blank($sender['sender_district_text'] ?? null)) {
            $sender['sender_district_text'] = District::find((int) $sender['sender_district'])?->name_th ?? '';
        }

        return $sender;
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    private function parseAndValidateCsv(string $realPath): array
    {
        $handle = fopen($realPath, 'rb');
        if ($handle === false) {
            return [[], ['ไม่สามารถเปิดไฟล์ CSV ได้']];
        }

        $headerIndexMap = null;
        $receivers = [];
        $errors = [];
        $lineNumber = 0;
        $dataRowCount = 0;

        try {
            while (($rawRow = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $lineNumber++;

                $trimmedRow = array_map(
                    fn ($cell) => trim((string) $cell),
                    $rawRow
                );

                if ($headerIndexMap === null && isset($trimmedRow[0])) {
                    $trimmedRow[0] = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $trimmedRow[0]));
                }

                if ($this->isEmptyRow($trimmedRow)) {
                    continue;
                }

                if ($headerIndexMap === null) {
                    $headerIndexMap = [];
                    foreach ($trimmedRow as $index => $headerCell) {
                        $normalizedHeader = strtolower($headerCell);
                        if ($normalizedHeader !== '' && ! array_key_exists($normalizedHeader, $headerIndexMap)) {
                            $headerIndexMap[$normalizedHeader] = $index;
                        }
                    }

                    $missingHeaders = array_values(array_diff(self::REQUIRED_HEADERS, array_keys($headerIndexMap)));
                    if ($missingHeaders !== []) {
                        return [[], ['ไฟล์ CSV ขาดคอลัมน์ที่จำเป็น: ' . implode(', ', $missingHeaders)]];
                    }

                    continue;
                }

                $dataRowCount++;
                if ($dataRowCount > self::MAX_ROWS) {
                    return [[], ['ไฟล์ CSV มีข้อมูลเกิน ' . self::MAX_ROWS . ' รายการ (รองรับสูงสุด ' . self::MAX_ROWS . ' รายการต่อครั้ง)']];
                }

                $rowData = [];
                foreach (self::REQUIRED_HEADERS as $column) {
                    $colIndex = $headerIndexMap[$column];
                    $rowData[$column] = $trimmedRow[$colIndex] ?? '';
                }

                [$receiverPayload, $rowErrors] = $this->validateAndTransformRow($rowData, $lineNumber);
                if ($rowErrors !== []) {
                    array_push($errors, ...$rowErrors);
                } elseif ($receiverPayload !== null) {
                    $receivers[] = $receiverPayload;
                }
            }
        } finally {
            fclose($handle);
        }

        if ($headerIndexMap === null || $dataRowCount === 0) {
            return [[], ['ไม่พบข้อมูลรายการผู้รับในไฟล์ CSV']];
        }

        return [$receivers, $errors];
    }

    /**
     * @param  array<string, string>  $row
     * @return array{0: ?array<string, mixed>, 1: array<int, string>}
     */
    private function validateAndTransformRow(array $row, int $lineNumber): array
    {
        $rowErrors = [];
        $prefix = "แถวที่ {$lineNumber}: ";

        $receiveName = $row['receive_name'];
        if ($receiveName === '') {
            $rowErrors[] = $prefix . 'กรุณาระบุชื่อผู้รับ';
        } elseif (mb_strlen($receiveName) > 100) {
            $rowErrors[] = $prefix . 'ชื่อผู้รับต้องไม่เกิน 100 ตัวอักษร';
        }

        $rawMobile = $row['receive_mobile'];
        $normalizedMobile = preg_replace('/[\s\-]+/', '', $rawMobile) ?? '';
        if ($rawMobile === '') {
            $rowErrors[] = $prefix . 'กรุณาระบุเบอร์โทรศัพท์ผู้รับ';
        } elseif (! preg_match('/^\d{9,10}$/', $normalizedMobile)) {
            $rowErrors[] = $prefix . 'เบอร์โทรศัพท์ผู้รับต้องเป็นตัวเลข 9-10 หลัก';
        }

        $receiveAddress = $row['receive_address'];
        if ($receiveAddress === '') {
            $rowErrors[] = $prefix . 'กรุณาระบุที่อยู่ผู้รับ';
        } elseif (mb_strlen($receiveAddress) > 255) {
            $rowErrors[] = $prefix . 'ที่อยู่ผู้รับต้องไม่เกิน 255 ตัวอักษร';
        }

        $provinceName = $row['province'];
        $amphureName = $row['district'];
        $districtName = $row['subdistrict'];

        $province = null;
        $amphure = null;
        $district = null;

        if ($provinceName === '') {
            $rowErrors[] = $prefix . 'กรุณาระบุจังหวัด';
        } else {
            $province = $this->findProvince($provinceName);
            if (! $province) {
                $rowErrors[] = $prefix . "ไม่พบจังหวัด \"{$provinceName}\"";
            }
        }

        if ($amphureName === '') {
            $rowErrors[] = $prefix . 'กรุณาระบุอำเภอ/เขต';
        } elseif ($province) {
            $amphure = $this->findAmphure($province->id, $amphureName);
            if (! $amphure) {
                $rowErrors[] = $prefix . "ไม่พบอำเภอ/เขต \"{$amphureName}\" ในจังหวัด \"{$provinceName}\"";
            }
        }

        if ($districtName === '') {
            $rowErrors[] = $prefix . 'กรุณาระบุตำบล/แขวง';
        } elseif ($amphure) {
            $district = $this->findDistrict($amphure->id, $districtName);
            if (! $district) {
                $rowErrors[] = $prefix . "ไม่พบตำบล/แขวง \"{$districtName}\" ในอำเภอ/เขต \"{$amphureName}\"";
            }
        }

        $zipCode = $row['zip_code'];
        if ($zipCode !== '' && ! preg_match('/^\d{5}$/', $zipCode)) {
            $rowErrors[] = $prefix . 'รหัสไปรษณีย์ต้องเป็นตัวเลข 5 หลัก';
        }

        $rawPrice = $row['parcel_price'];
        if ($rawPrice === '' || ! is_numeric($rawPrice) || (float) $rawPrice < 0) {
            $rowErrors[] = $prefix . 'ราคาพัสดุต้องเป็นตัวเลขที่มากกว่าหรือเท่ากับ 0';
        }

        $paymentType = $this->resolvePaymentType($row['payment_type']);
        if ($paymentType === null) {
            $rowErrors[] = $prefix . 'รูปแบบการชำระเงินไม่ถูกต้อง';
        }

        if ($rowErrors !== []) {
            return [null, $rowErrors];
        }

        $resolvedZipCode = $zipCode !== ''
            ? $zipCode
            : ($district && $district->zip_code ? (string) $district->zip_code : null);

        return [[
            'receive_name' => $receiveName,
            'receive_mobile' => $normalizedMobile,
            'receive_address' => $receiveAddress,
            'receive_province' => $province->id,
            'receive_amphure' => $amphure->id,
            'receive_district' => $district->id,
            'receive_province_text' => $province->name_th,
            'receive_amphure_text' => $amphure->name_th,
            'receive_district_text' => $district->name_th,
            'receive_zip_code' => $resolvedZipCode,
            'parcel_description' => $row['parcel_description'] !== '' ? $row['parcel_description'] : null,
            'parcel_pice' => (float) $rawPrice,
            'payment_type' => $paymentType,
            'pickup_type' => '0',
        ], []];
    }

    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    private function resolvePaymentType(string $value): ?string
    {
        $normalized = mb_strtolower(trim($value));

        return match ($normalized) {
            '1', 'immediately', 'จ่ายทันที', 'จ่ายเงินทันที' => '1',
            '2', 'on_delivery', 'cod', 'เก็บเงินปลายทาง' => '2',
            default => null,
        };
    }

    private function findProvince(string $name): ?Province
    {
        if (! array_key_exists($name, $this->provinceCache)) {
            $this->provinceCache[$name] = Province::where('name_th', $name)->first();
        }

        return $this->provinceCache[$name];
    }

    private function findAmphure(int $provinceId, string $name): ?Amphure
    {
        $key = $provinceId . '|' . $name;
        if (! array_key_exists($key, $this->amphureCache)) {
            $this->amphureCache[$key] = Amphure::where('province_id', $provinceId)
                ->where('name_th', $name)
                ->first();
        }

        return $this->amphureCache[$key];
    }

    private function findDistrict(int $amphureId, string $name): ?District
    {
        $key = $amphureId . '|' . $name;
        if (! array_key_exists($key, $this->districtCache)) {
            $this->districtCache[$key] = District::where('amphure_id', $amphureId)
                ->where('name_th', $name)
                ->first();
        }

        return $this->districtCache[$key];
    }
}
