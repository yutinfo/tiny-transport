<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Amphure;
use App\Models\District;
use App\Models\Order;
use App\Models\OrderReceive;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OrderImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = User::ROLE_ADMIN, string $suffix = '1'): User
    {
        return User::create([
            'username' => "{$role}-import-{$suffix}",
            'password' => 'password',
            'name' => ucfirst($role),
            'last_name' => 'Importer',
            'email' => "{$role}-import-{$suffix}@example.com",
            'status' => 'active',
            'role_name' => $role,
        ]);
    }

    /**
     * @return array{0: Province, 1: Amphure, 2: District}
     */
    private function seedLocation(): array
    {
        $province = Province::create([
            'code' => '10',
            'name_th' => 'กรุงเทพมหานคร',
            'name_en' => 'Bangkok',
            'geography_id' => 2,
        ]);

        $amphure = Amphure::create([
            'code' => '1001',
            'name_th' => 'เขตพระนคร',
            'name_en' => 'Phra Nakhon',
            'province_id' => $province->id,
        ]);

        $district = District::create([
            'zip_code' => 10200,
            'name_th' => 'พระบรมมหาราชวัง',
            'name_en' => 'Phra Borom Maha Ratchawang',
            'amphure_id' => $amphure->id,
        ]);

        return [$province, $amphure, $district];
    }

    private function csvUpload(string $content, string $filename = 'receivers.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    private function senderPayload(array $overrides = []): array
    {
        return array_merge([
            'sender_name' => 'ร้านสมชาย',
            'sender_mobile' => '081-234-5678',
            'sender_address' => '99 ถนนสุขุมวิท',
            'sender_zip_code' => '10110',
        ], $overrides);
    }

    public function test_template_download_returns_utf8_bom_and_expected_headers(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'tpl');

        $response = $this->actingAs($admin)->get(route('admin.orders.import.template'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString(
            'receive_name,receive_mobile,receive_address,province,district,subdistrict,zip_code,parcel_description,parcel_price,payment_type',
            $content
        );
    }

    public function test_valid_two_row_import_creates_order_receivers_and_activity_log(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'valid');
        [$province, $amphure, $district] = $this->seedLocation();

        $csv = implode("\n", [
            'receive_name,receive_mobile,receive_address,province,district,subdistrict,zip_code,parcel_description,parcel_price,payment_type',
            'ผู้รับหนึ่ง,089-111-2222,12/3 ถนนราชดำเนิน,กรุงเทพมหานคร,เขตพระนคร,พระบรมมหาราชวัง,10200,กล่องเสื้อผ้า,150.50,immediately',
            'ผู้รับสอง,089 333 4444,45/6 ถนนดินสอ,กรุงเทพมหานคร,เขตพระนคร,พระบรมมหาราชวัง,,ซองเอกสาร,0,เก็บเงินปลายทาง',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.import.store'), array_merge(
            $this->senderPayload(),
            ['file' => $this->csvUpload($csv)]
        ));

        $order = Order::with('receivers')->first();
        $this->assertNotNull($order);

        $response->assertRedirect(route('admin.orders.edit', ['id' => $order->id]));
        $response->assertSessionHas('success', 'นำเข้า 2 รายการสำเร็จ');

        $this->assertSame(1, Order::count());
        $this->assertSame(2, OrderReceive::count());
        $this->assertSame('ร้านสมชาย', $order->customer_name);
        $this->assertSame('0812345678', $order->customer_mobile);
        $this->assertSame(2, $order->parcel_amount);
        $this->assertEquals(150.5, (float) $order->parcel_total);

        $first = $order->receivers->firstWhere('receive_name', 'ผู้รับหนึ่ง');
        $second = $order->receivers->firstWhere('receive_name', 'ผู้รับสอง');

        $this->assertNotNull($first);
        $this->assertSame('0891112222', $first->receive_mobile);
        $this->assertSame($province->id, $first->province_id);
        $this->assertSame($amphure->id, $first->amphures_id);
        $this->assertSame($district->id, $first->district_id);
        $this->assertSame('กรุงเทพมหานคร', $first->province_name);
        $this->assertSame('เขตพระนคร', $first->amphures_name);
        $this->assertSame('พระบรมมหาราชวัง', $first->district_name);
        $this->assertSame('10200', $first->zip_code);
        $this->assertSame('immediately', $first->payment_type);

        $this->assertNotNull($second);
        $this->assertSame('0893334444', $second->receive_mobile);
        $this->assertSame($province->id, $second->province_id);
        $this->assertSame($amphure->id, $second->amphures_id);
        $this->assertSame($district->id, $second->district_id);
        $this->assertSame('10200', $second->zip_code);
        $this->assertSame('on_delivery', $second->payment_type);
        $this->assertEquals(0.0, (float) $second->getParcelPriceValue());

        $log = ActivityLog::where('action', 'order.imported')
            ->where('subject_type', Order::class)
            ->where('subject_id', $order->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($order->code, $log->new_values['code'] ?? null);
        $this->assertSame(2, $log->new_values['receiver_count'] ?? null);
        $this->assertArrayNotHasKey('receivers', $log->new_values ?? []);
    }

    public function test_invalid_row_saves_nothing_and_reports_row_number(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'inv');
        $this->seedLocation();

        $csv = implode("\n", [
            'receive_name,receive_mobile,receive_address,province,district,subdistrict,zip_code,parcel_description,parcel_price,payment_type',
            'ผู้รับหนึ่ง,0891112222,12/3 ถนนราชดำเนิน,กรุงเทพมหานคร,เขตพระนคร,พระบรมมหาราชวัง,10200,กล่อง,100,immediately',
            'ผู้รับสอง,123,45/6 ถนนดินสอ,กรุงเทพมหานคร,เขตพระนคร,พระบรมมหาราชวัง,10200,กล่อง,-50,immediately',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.orders.import'))
            ->post(route('admin.orders.import.store'), array_merge(
                $this->senderPayload(),
                ['file' => $this->csvUpload($csv)]
            ));

        $response->assertRedirect(route('admin.orders.import'));
        $response->assertSessionHasErrors('file');
        $response->assertSessionHasInput('sender_name', 'ร้านสมชาย');

        $errors = session('errors')->get('file');
        $this->assertTrue(
            collect($errors)->contains(fn (string $msg) => str_contains($msg, 'แถวที่ 3')),
            'Expected validation errors to mention แถวที่ 3, got: ' . implode(' | ', $errors)
        );

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderReceive::count());
        $this->assertSame(0, ActivityLog::where('action', 'order.imported')->count());
    }

    public function test_unknown_province_returns_validation_error_and_saves_nothing(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'prov');
        $this->seedLocation();

        $csv = implode("\n", [
            'receive_name,receive_mobile,receive_address,province,district,subdistrict,zip_code,parcel_description,parcel_price,payment_type',
            'ผู้รับหนึ่ง,0891112222,12/3 ถนนราชดำเนิน,จังหวัดไม่มีจริง,เขตพระนคร,พระบรมมหาราชวัง,10200,กล่อง,100,immediately',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.orders.import'))
            ->post(route('admin.orders.import.store'), array_merge(
                $this->senderPayload(),
                ['file' => $this->csvUpload($csv)]
            ));

        $response->assertRedirect(route('admin.orders.import'));
        $response->assertSessionHasErrors('file');

        $errors = session('errors')->get('file');
        $this->assertTrue(
            collect($errors)->contains(fn (string $msg) => str_contains($msg, 'แถวที่ 2') && str_contains($msg, 'จังหวัดไม่มีจริง'))
        );

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderReceive::count());
    }

    public function test_more_than_500_rows_returns_error_and_saves_nothing(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'max');
        $this->seedLocation();

        $lines = [
            'receive_name,receive_mobile,receive_address,province,district,subdistrict,zip_code,parcel_description,parcel_price,payment_type',
        ];

        for ($i = 1; $i <= 501; $i++) {
            $lines[] = "ผู้รับ{$i},0891112222,12/3 ถนนราชดำเนิน,กรุงเทพมหานคร,เขตพระนคร,พระบรมมหาราชวัง,10200,กล่อง,100,immediately";
        }

        $response = $this->actingAs($admin)
            ->from(route('admin.orders.import'))
            ->post(route('admin.orders.import.store'), array_merge(
                $this->senderPayload(),
                ['file' => $this->csvUpload(implode("\n", $lines))]
            ));

        $response->assertRedirect(route('admin.orders.import'));
        $response->assertSessionHasErrors('file');

        $errors = session('errors')->get('file');
        $this->assertTrue(
            collect($errors)->contains(fn (string $msg) => str_contains($msg, '500'))
        );

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderReceive::count());
    }

    public function test_driver_role_cannot_access_import_routes(): void
    {
        $driver = $this->createUser(User::ROLE_DRIVER, 'drv');

        $this->actingAs($driver)
            ->get(route('admin.orders.import'))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('admin.orders.import.template'))
            ->assertForbidden();

        $this->actingAs($driver)
            ->post(route('admin.orders.import.store'), [])
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.orders.import'))
            ->assertRedirect('/login');

        $this->get(route('admin.orders.import.template'))
            ->assertRedirect('/login');

        $this->post(route('admin.orders.import.store'), [])
            ->assertRedirect('/login');
    }

    public function test_headers_in_different_order_and_case_still_import_successfully(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'order');
        [$province, $amphure, $district] = $this->seedLocation();

        $csv = implode("\n", [
            'Payment_Type,Parcel_Price,RECEIVE_NAME,receive_mobile,subdistrict,district,province,receive_address,zip_code,parcel_description',
            'จ่ายทันที,250,ผู้รับสลับคอลัมน์,081-999-8888,พระบรมมหาราชวัง,เขตพระนคร,กรุงเทพมหานคร,77 ถนนหน้าพระลาน,10200,พัสดุสลับคอลัมน์',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.import.store'), array_merge(
            $this->senderPayload(),
            ['file' => $this->csvUpload($csv)]
        ));

        $order = Order::with('receivers')->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('admin.orders.edit', ['id' => $order->id]));

        $receiver = $order->receivers->first();
        $this->assertNotNull($receiver);
        $this->assertSame('ผู้รับสลับคอลัมน์', $receiver->receive_name);
        $this->assertSame('0819998888', $receiver->receive_mobile);
        $this->assertSame($province->id, $receiver->province_id);
        $this->assertSame($amphure->id, $receiver->amphures_id);
        $this->assertSame($district->id, $receiver->district_id);
        $this->assertSame('immediately', $receiver->payment_type);
        $this->assertEquals(250.0, (float) $receiver->getParcelPriceValue());
    }

    public function test_utf8_bom_csv_file_imports_successfully(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'bom');
        $this->seedLocation();

        $csv = "\xEF\xBB\xBF" . implode("\r\n", [
            'receive_name,receive_mobile,receive_address,province,district,subdistrict,zip_code,parcel_description,parcel_price,payment_type',
            'ผู้รับไฟล์บอม,082-555-6666,88 ถนนตะนาว,กรุงเทพมหานคร,เขตพระนคร,พระบรมมหาราชวัง,10200,กล่องบอม,120,on_delivery',
            '',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.import.store'), array_merge(
            $this->senderPayload(),
            ['file' => $this->csvUpload($csv, 'bom.csv')]
        ));

        $order = Order::with('receivers')->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('admin.orders.edit', ['id' => $order->id]));
        $response->assertSessionHas('success', 'นำเข้า 1 รายการสำเร็จ');

        $this->assertSame(1, $order->receivers->count());
        $this->assertSame('ผู้รับไฟล์บอม', $order->receivers->first()->receive_name);
    }
}
