<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksDriverTripItemOwnership;
use App\Models\TripItem;
use App\Services\ActivityLogger;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class DriverProofOfDeliveryController extends Controller
{
    use ChecksDriverTripItemOwnership;

    public function store(
        TripItem $tripItem,
        Request $request,
        TripService $tripService,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $tripItem = $this->ensureDriverOwnsTripItem($tripItem);

        $data = $request->validate([
            'photo' => 'required_without:signature|nullable|file|image|mimes:jpg,jpeg,png,webp|max:5120',
            'signature' => 'required_without:photo|nullable|string|max:400000',
            'recipient_name' => 'nullable|string|max:100',
        ], [
            'photo.required_without' => 'กรุณาแนบรูปถ่ายหรือเซ็นลายเซ็น',
            'photo.uploaded' => 'อัปโหลดรูปถ่ายไม่สำเร็จ กรุณาใช้ไฟล์ขนาดไม่เกิน 5 MB',
            'photo.image' => 'กรุณาแนบไฟล์รูปถ่าย',
            'photo.mimes' => 'กรุณาใช้รูปถ่ายชนิด JPG, PNG หรือ WEBP',
            'photo.max' => 'รูปถ่ายต้องมีขนาดไม่เกิน 5 MB',
            'signature.required_without' => 'กรุณาแนบรูปถ่ายหรือเซ็นลายเซ็น',
            'signature.string' => 'ลายเซ็นไม่ถูกต้อง กรุณาเซ็นใหม่',
            'signature.max' => 'ลายเซ็นมีขนาดใหญ่เกินไป กรุณาเซ็นใหม่',
            'recipient_name.string' => 'กรุณาระบุชื่อผู้รับเป็นข้อความ',
            'recipient_name.max' => 'ชื่อผู้รับต้องมีความยาวไม่เกิน 100 ตัวอักษร',
        ]);

        $photo = $data['photo'] ?? null;
        $signature = isset($data['signature']) ? $this->decodeSignature($data['signature']) : null;
        $disk = Storage::disk('local');
        $newPaths = [];

        try {
            $oldPaths = DB::transaction(function () use ($tripItem, $tripService, $activityLogger, $photo, $signature, $data, $disk, &$newPaths) {
                $item = $this->ensureDriverOwnsTripItem($tripItem, lockForUpdate: true);
                $tripService->ensureTripModifiable($item->trip);

                $directory = "pod/{$item->trip_id}/{$item->id}";
                $oldPaths = array_filter([$item->pod_photo_path, $item->pod_signature_path]);
                $photoPath = null;
                $signaturePath = null;

                if ($photo !== null) {
                    $filename = 'photo-' . Str::uuid() . '.' . $photo->extension();
                    $photoPath = $directory . '/' . $filename;
                    $newPaths[] = $photoPath;
                    if ($disk->putFileAs($directory, $photo, $filename) === false) {
                        throw new RuntimeException('Unable to store the proof of delivery photo.');
                    }
                }

                if ($signature !== null) {
                    $signaturePath = $directory . '/signature-' . Str::uuid() . '.png';
                    $newPaths[] = $signaturePath;
                    if (! $disk->put($signaturePath, $signature)) {
                        throw new RuntimeException('Unable to store the proof of delivery signature.');
                    }
                }

                $item->update([
                    'pod_photo_path' => $photoPath,
                    'pod_signature_path' => $signaturePath,
                    'pod_recipient_name' => $data['recipient_name'] ?? null,
                    'pod_captured_at' => now(),
                ]);

                $activityLogger->log('trip_item.pod_uploaded', $item, [], [
                    'has_photo' => $photoPath !== null,
                    'has_signature' => $signaturePath !== null,
                ], 'บันทึกหลักฐานการส่ง ' . $item->parcel_code);

                return $oldPaths;
            });
        } catch (Throwable $exception) {
            $disk->delete($newPaths);

            if ($exception instanceof InvalidArgumentException) {
                return back()->withErrors(['proof' => $exception->getMessage()]);
            }

            throw $exception;
        }

        if (! $disk->delete($oldPaths)) {
            report(new RuntimeException("Unable to delete replaced proof of delivery for trip item {$tripItem->id}."));
        }

        return redirect()->route('driver.trips.show', $tripItem->trip_id)->with('success', 'บันทึกหลักฐานการส่งแล้ว');
    }

    private function decodeSignature(string $signature): string
    {
        $prefix = 'data:image/png;base64,';
        $bytes = str_starts_with($signature, $prefix)
            ? base64_decode(substr($signature, strlen($prefix)), true)
            : false;

        if ($bytes === false || strlen($bytes) > 300 * 1024 || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw ValidationException::withMessages(['signature' => 'ลายเซ็นไม่ถูกต้อง กรุณาเซ็นใหม่']);
        }

        return $bytes;
    }
}
