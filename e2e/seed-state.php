<?php

// Prints ids from the freshly seeded e2e database as JSON for the Playwright suite.
// Run inside the app-e2e container: php e2e/seed-state.php

use App\Models\Driver;
use App\Models\OrderReceive;
use App\Models\User;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$driverUser = User::where('username', 'driver')->firstOrFail();
$driver = Driver::where('user_id', $driverUser->id)->firstOrFail();

echo json_encode([
    'driverId' => $driver->id,
    'driverName' => $driver->name,
    'trackedParcel' => OrderReceive::orderBy('id')->value('parcel_code'),
], JSON_UNESCAPED_UNICODE);
