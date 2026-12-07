<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderReceive;
use App\Models\Trip;
use App\Models\TripItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProofOfDeliveryFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jBf8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_owner_uploads_photo_signature_and_recipient(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();

        $this->actingAs($driver)->post(route('driver.trip-items.proof.store', $item), [
            'photo' => $this->photo(),
            'signature' => $this->signature(),
            'recipient_name' => 'สมชาย ใจดี',
        ])->assertRedirect(route('driver.trips.show', $trip))->assertSessionHas('success');

        $item->refresh();
        $prefix = "pod/{$trip->id}/{$item->id}";
        $this->assertMatchesRegularExpression("~^{$prefix}/photo-[a-f0-9-]+\.png$~", $item->pod_photo_path);
        $this->assertMatchesRegularExpression("~^{$prefix}/signature-[a-f0-9-]+\.png$~", $item->pod_signature_path);
        Storage::disk('local')->assertExists([$item->pod_photo_path, $item->pod_signature_path]);
        $this->assertSame(base64_decode(self::PNG), Storage::disk('local')->get($item->pod_signature_path));
        $this->assertSame('สมชาย ใจดี', $item->pod_recipient_name);
        $this->assertInstanceOf(CarbonInterface::class, $item->pod_captured_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $driver->id,
            'subject_type' => TripItem::class,
            'subject_id' => $item->id,
            'action' => 'trip_item.pod_uploaded',
        ]);
    }

    public function test_another_driver_cannot_upload_proof(): void
    {
        [, , $item] = $this->driverTripItem();

        $this->actingAs($this->user('other-driver'))
            ->post(route('driver.trip-items.proof.store', $item), ['photo' => $this->photo()])
            ->assertForbidden();

        $this->assertNull($item->fresh()->pod_captured_at);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseMissing('activity_logs', ['action' => 'trip_item.pod_uploaded']);
    }

    public function test_invalid_or_missing_proof_is_rejected(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();
        $this->actingAs($driver);

        foreach ([
            'data:image/jpeg;base64,' . self::PNG,
            'data:image/png;base64,###',
            'data:image/png;base64,' . base64_encode('plain text'),
            'data:image/png;base64,' . str_repeat('A', 400000),
        ] as $signature) {
            $this->from(route('driver.trips.show', $trip))
                ->post(route('driver.trip-items.proof.store', $item), ['signature' => $signature])
                ->assertRedirect(route('driver.trips.show', $trip))
                ->assertSessionHasErrors('signature');
            $this->assertNull(session()->getOldInput('signature'));
        }

        $this->postJson(route('driver.trip-items.proof.store', $item), [
            'photo' => UploadedFile::fake()->createWithContent('proof.txt', 'plain text'),
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');

        $this->postJson(route('driver.trip-items.proof.store', $item), [
            'photo' => $this->photo()->size(5121),
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');

        $this->postJson(route('driver.trip-items.proof.store', $item), [
            'recipient_name' => 'Receiver',
        ])->assertUnprocessable()->assertJsonValidationErrors(['photo', 'signature']);

        $this->assertNull($item->fresh()->pod_captured_at);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_completed_and_cancelled_trips_reject_uploads(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();

        foreach ([Trip::STATUS_COMPLETED, Trip::STATUS_CANCELLED] as $status) {
            $trip->update(['status' => $status]);

            $this->actingAs($driver)->from(route('driver.trips.show', $trip))
                ->post(route('driver.trip-items.proof.store', $item), ['signature' => $this->signature()])
                ->assertRedirect(route('driver.trips.show', $trip))
                ->assertSessionHasErrors('proof');
        }

        $this->assertNull($item->fresh()->pod_captured_at);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_driver_file_access_requires_ownership_and_an_existing_file(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();
        $photoUrl = route('driver.trip-items.proof.show', [$item, 'photo']);
        $signatureUrl = route('driver.trip-items.proof.show', [$item, 'signature']);
        $this->get($photoUrl)->assertRedirect('/login');

        $this->actingAs($driver)->get($photoUrl)->assertNotFound();
        $this->post(route('driver.trip-items.proof.store', $item), [
            'photo' => $this->photo(),
            'signature' => $this->signature(),
        ])->assertRedirect(route('driver.trips.show', $trip));
        $item->refresh();

        $response = $this->get($photoUrl);
        $response->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertStreamedContent(Storage::disk('local')->get($item->pod_photo_path));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertSame('0', $response->headers->getCacheControlDirective('max-age'));

        $this->get($signatureUrl)->assertOk()->assertStreamedContent(base64_decode(self::PNG));
        $this->get(route('driver.trip-items.proof.show', [$item, 'unknown']))->assertNotFound();
        $this->actingAs($this->user('other-driver'))->get($photoUrl)->assertForbidden();

        Storage::disk('local')->delete($item->pod_photo_path);
        $this->actingAs($driver)->get($photoUrl)->assertNotFound();
    }

    public function test_admin_and_staff_can_view_proof_but_drivers_cannot_use_the_admin_route(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();
        $this->actingAs($driver)->post(route('driver.trip-items.proof.store', $item), [
            'signature' => $this->signature(),
            'recipient_name' => 'สมชาย ใจดี',
        ])->assertRedirect(route('driver.trips.show', $trip));

        $url = route('admin.trip-items.proof.show', [$item, 'signature']);
        $this->get($url)->assertForbidden();

        $this->actingAs($this->user('staff-pod', User::ROLE_STAFF))
            ->get($url)->assertOk()->assertStreamedContent(base64_decode(self::PNG));

        $this->actingAs($this->user('admin-pod', User::ROLE_ADMIN))
            ->get($url)->assertOk()->assertStreamedContent(base64_decode(self::PNG));

        $response = $this->getJson(route('admin.trips.items.data', $trip))->assertOk();
        $this->assertStringContainsString($url, $response->json('data.0.actions'));
        $this->assertStringContainsString('สมชาย ใจดี', $response->json('data.0.actions'));
    }

    public function test_replacing_proof_deletes_old_photo_and_signature(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();
        $url = route('driver.trip-items.proof.store', $item);
        $this->actingAs($driver)->post($url, [
            'photo' => $this->photo(),
            'signature' => $this->signature(),
        ])->assertRedirect(route('driver.trips.show', $trip));
        $item->refresh();
        $oldPaths = [$item->pod_photo_path, $item->pod_signature_path];

        $this->post($url, ['photo' => $this->photo()])->assertRedirect(route('driver.trips.show', $trip));

        $item->refresh();
        Storage::disk('local')->assertMissing($oldPaths);
        Storage::disk('local')->assertExists($item->pod_photo_path);
        $this->assertNull($item->pod_signature_path);
    }

    public function test_driver_trip_page_contains_qr_and_proof_controls(): void
    {
        [$driver, $trip, $item] = $this->driverTripItem();
        $this->actingAs($driver)->get(route('driver.trips.show', $trip))
            ->assertOk()
            ->assertSee('data-parcel-code="' . $item->parcel_code . '"', false)
            ->assertSee('id="driver-qr-modal"', false)
            ->assertSee('id="driver-qr-video"', false)
            ->assertSee('id="driver-qr-code"', false)
            ->assertSee('id="driver-proof-canvas"', false)
            ->assertSee('capture="environment"', false);
    }

    private function user(string $username, string $role = User::ROLE_DRIVER): User
    {
        return User::create([
            'username' => $username,
            'password' => 'driver1234',
            'name' => 'Proof',
            'last_name' => 'Delivery',
            'email' => $username . '@example.com',
            'status' => 'active',
            'role_name' => $role,
        ]);
    }

    private function driverTripItem(): array
    {
        $driver = $this->user('owner-driver');
        $trip = Trip::create([
            'code' => 'RUN-POD-0001',
            'trip_date' => '2026-12-08',
            'driver_user_id' => $driver->id,
            'status' => Trip::STATUS_IN_TRANSIT,
        ]);
        $order = Order::create([
            'code' => 'OR-POD-TEST',
            'customer_name' => 'Sender',
            'customer_mobile' => '0800000000',
            'parcel_amount' => 1,
            'parcel_total' => 0,
            'order_status' => 'waiting',
        ]);
        $receiver = OrderReceive::create([
            'order_id' => $order->id,
            'parcel_code' => 'P-POD-TEST',
            'receive_name' => 'Receiver',
            'receive_mobile' => '0811111111',
            'parcel_pickup_type' => 'delivery',
            'payment_type' => 'on_delivery',
            'delivery_status' => 'waiting',
            'payment_status' => 'waiting',
            'parcel_pice' => 0,
        ]);
        $item = TripItem::create([
            'trip_id' => $trip->id,
            'order_id' => $order->id,
            'order_receive_id' => $receiver->id,
            'parcel_code' => $receiver->parcel_code,
        ]);

        return [$driver, $trip, $item];
    }

    private function photo(): UploadedFile
    {
        // Laravel's image fake requires GD, which the project's Docker image omits.
        if (function_exists('imagecreatetruecolor')) {
            return UploadedFile::fake()->image('proof.png');
        }

        return UploadedFile::fake()->createWithContent('proof.png', base64_decode(self::PNG));
    }

    private function signature(): string
    {
        return 'data:image/png;base64,' . self::PNG;
    }
}
