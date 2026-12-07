<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksDriverTripItemOwnership;
use App\Models\TripItem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TripItemProofController extends Controller
{
    use ChecksDriverTripItemOwnership;

    public function showForDriver(TripItem $tripItem, string $kind): StreamedResponse
    {
        return $this->show($this->ensureDriverOwnsTripItem($tripItem), $kind);
    }

    public function show(TripItem $tripItem, string $kind): StreamedResponse
    {
        $path = match ($kind) {
            'photo' => $tripItem->pod_photo_path,
            'signature' => $tripItem->pod_signature_path,
            default => null,
        };
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, max-age=0']);
    }
}
