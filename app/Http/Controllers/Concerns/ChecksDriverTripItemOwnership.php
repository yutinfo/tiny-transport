<?php

namespace App\Http\Controllers\Concerns;

use App\Models\TripItem;
use Illuminate\Support\Facades\Auth;

trait ChecksDriverTripItemOwnership
{
    private function ensureDriverOwnsTripItem(TripItem $tripItem, bool $lockForUpdate = false): TripItem
    {
        if ($lockForUpdate) {
            $tripItem = TripItem::query()->lockForUpdate()->findOrFail($tripItem->getKey());
            $tripItem->load(['trip' => fn ($query) => $query->lockForUpdate()]);
        } else {
            $tripItem = $tripItem->fresh(['trip']) ?: $tripItem;
        }

        if (! $tripItem->trip || (int) $tripItem->trip->driver_user_id !== (int) Auth::id()) {
            abort(403);
        }

        return $tripItem;
    }
}
