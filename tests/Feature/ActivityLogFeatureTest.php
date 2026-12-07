<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Order;
use App\Models\OrderReceive;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\TripItem;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ActivityLogFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createUser(string $role = User::ROLE_ADMIN, string $suffix = '1'): User
    {
        return User::create([
            'username' => "{$role}-al-{$suffix}",
            'password' => 'password',
            'name' => ucfirst($role),
            'last_name' => 'Audit',
            'email' => "{$role}-al-{$suffix}@example.com",
            'status' => 'active',
            'role_name' => $role,
        ]);
    }

    private function createTripWithItem(array $tripOverrides = []): array
    {
        $trip = Trip::create(array_merge([
            'code' => 'RUN-20261207-0001',
            'trip_date' => '2026-12-07',
            'driver_name' => 'Driver One',
            'driver_mobile' => '0809999999',
            'status' => Trip::STATUS_IN_TRANSIT,
        ], $tripOverrides));

        $order = Order::create([
            'code' => 'OR2026AL001',
            'customer_name' => 'Sender Audit',
            'customer_mobile' => '0811111111',
            'parcel_amount' => 1,
            'parcel_total' => 250,
            'order_status' => 'waiting',
        ]);

        $receiver = OrderReceive::create([
            'order_id' => $order->id,
            'parcel_code' => 'P2026AL0001',
            'receive_name' => 'Receiver Audit',
            'receive_mobile' => '0822222222',
            'parcel_pickup_type' => 'delivery',
            'payment_type' => 'on_delivery',
            'delivery_status' => TripItem::DELIVERY_STATUS_WAITING,
            'payment_status' => TripItem::PAYMENT_STATUS_WAITING,
            'parcel_pice' => 250,
        ]);

        $tripItem = TripItem::create([
            'trip_id' => $trip->id,
            'order_id' => $order->id,
            'order_receive_id' => $receiver->id,
            'parcel_code' => $receiver->parcel_code,
            'delivery_status' => TripItem::DELIVERY_STATUS_WAITING,
            'payment_status' => TripItem::PAYMENT_STATUS_WAITING,
            'cod_amount' => 250,
            'collected_amount' => 0,
        ]);

        return [$trip, $tripItem, $receiver, $order];
    }

    public function test_updating_trip_item_cod_logs_cod_changed_with_old_and_new_values(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'cod');
        [$trip, $tripItem] = $this->createTripWithItem();

        $this->actingAs($admin)
            ->post('/admin/trip-items/' . $tripItem->id . '/payment-status', [
                'payment_status' => TripItem::PAYMENT_STATUS_PAID,
                'collected_amount' => 150,
                'note' => 'เก็บเงินบางส่วน',
            ])
            ->assertRedirect(route('admin.trips.show', $trip->id));

        $log = ActivityLog::query()
            ->where('action', 'trip_item.cod_changed')
            ->where('subject_type', TripItem::class)
            ->where('subject_id', $tripItem->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['collected_amount' => 0], $log->old_values);
        $this->assertSame(['collected_amount' => 150], $log->new_values);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'trip_item.payment_changed',
            'subject_type' => TripItem::class,
            'subject_id' => $tripItem->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_deleting_trip_cost_logs_trip_cost_deleted(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'cost');
        [$trip] = $this->createTripWithItem(['code' => 'RUN-20261207-0002']);

        $cost = TripCost::create([
            'trip_id' => $trip->id,
            'type' => TripCost::TYPE_FUEL,
            'description' => 'เติมน้ำมันรอบเช้า',
            'amount' => 500,
        ]);

        $this->actingAs($admin)
            ->delete('/admin/trip-costs/' . $cost->id)
            ->assertRedirect(route('admin.trips.show', $trip));

        $log = ActivityLog::query()
            ->where('action', 'trip_cost.deleted')
            ->where('subject_type', TripCost::class)
            ->where('subject_id', $cost->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(TripCost::TYPE_FUEL, $log->old_values['type'] ?? null);
        $this->assertEquals(500, $log->old_values['amount'] ?? null);
        $this->assertNull($log->new_values);
    }

    public function test_resetting_driver_password_logs_action_without_password_in_payload(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'drv');
        $driverUser = $this->createUser(User::ROLE_DRIVER, 'drv1');
        $driver = Driver::create([
            'code' => 'DRV-9001',
            'name' => 'Somchai',
            'last_name' => 'Driver',
            'mobile' => '0891112222',
            'status' => Driver::STATUS_ACTIVE,
            'user_id' => $driverUser->id,
        ]);

        $newPassword = 'VerySecretNewPassword123!';

        $this->actingAs($admin)
            ->post('/admin/drivers/' . $driver->id . '/reset-password', [
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertRedirect(route('admin.drivers.edit', $driver));

        $log = ActivityLog::query()
            ->where('action', 'driver.password_reset')
            ->where('subject_type', Driver::class)
            ->where('subject_id', $driver->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertNull($log->old_values);
        $this->assertIsArray($log->new_values);
        $this->assertArrayNotHasKey('password', $log->new_values);
        $this->assertArrayNotHasKey('password_confirmation', $log->new_values);
        $this->assertStringNotContainsString($newPassword, json_encode($log->new_values));
    }

    public function test_activity_logger_strips_secret_keys_and_keeps_only_changed_fields(): void
    {
        $logger = app(ActivityLogger::class);

        $log = $logger->log(
            'user.updated',
            null,
            [
                'name' => 'Same',
                'role_name' => 'staff',
                'password' => 'old-secret',
                'password_confirmation' => 'old-secret',
                'remember_token' => 'old-remember',
                'token' => 'old-token',
                'api_token' => 'old-api-token',
            ],
            [
                'name' => 'Same',
                'role_name' => 'admin',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
                'remember_token' => 'new-remember',
                'token' => 'new-token',
                'api_token' => 'new-api-token',
            ],
            'ทดสอบกรองคีย์ลับ'
        );

        $this->assertSame(['role_name' => 'staff'], $log->old_values);
        $this->assertSame(['role_name' => 'admin'], $log->new_values);
    }

    public function test_auth_events_log_login_failed_logout_and_lockout(): void
    {
        $user = $this->createUser(User::ROLE_STAFF, 'auth1');

        // 1. Successful login via HTTP route
        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect();

        $loginLog = ActivityLog::query()
            ->where('action', 'auth.login')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($loginLog);
        $this->assertSame($user->username, $loginLog->new_values['username'] ?? null);

        // 2. Logout via HTTP route
        $this->post('/logout')->assertRedirect('/login');

        $logoutLog = ActivityLog::query()
            ->where('action', 'auth.logout')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($logoutLog);

        // 3. Failed login event (guard attempt fires Failed event)
        $this->assertFalse(Auth::attempt([
            'username' => $user->username,
            'password' => 'wrong-password-secret',
        ]));

        $failedLog = ActivityLog::query()
            ->where('action', 'auth.login_failed')
            ->latest('id')
            ->first();
        $this->assertNotNull($failedLog);
        $this->assertSame($user->username, $failedLog->new_values['username'] ?? null);
        $this->assertArrayNotHasKey('password', $failedLog->new_values ?? []);
        $this->assertStringNotContainsString('wrong-password-secret', json_encode($failedLog->new_values));

        // 4. Lockout event
        $lockoutRequest = Request::create('/login', 'POST', [
            'username' => $user->username,
        ]);
        event(new Lockout($lockoutRequest));

        $lockoutLog = ActivityLog::query()
            ->where('action', 'auth.lockout')
            ->latest('id')
            ->first();
        $this->assertNotNull($lockoutLog);
        $this->assertSame($user->username, $lockoutLog->new_values['username'] ?? null);
    }

    public function test_audit_log_pages_and_data_endpoint_enforce_admin_role_and_filters(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'ui');
        $staff = $this->createUser(User::ROLE_STAFF, 'ui');
        $driver = $this->createUser(User::ROLE_DRIVER, 'ui');

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'trip.created',
            'subject_type' => Trip::class,
            'subject_id' => 10,
            'description' => 'สร้างรอบขนส่ง',
            'old_values' => null,
            'new_values' => ['code' => 'RUN-001'],
            'ip_address' => '127.0.0.1',
            'created_at' => '2026-12-07 10:00:00',
        ]);

        ActivityLog::create([
            'user_id' => $staff->id,
            'action' => 'order.created',
            'subject_type' => Order::class,
            'subject_id' => 20,
            'description' => 'สร้างออเดอร์',
            'old_values' => null,
            'new_values' => ['code' => 'OR-001'],
            'ip_address' => '127.0.0.2',
            'created_at' => '2026-12-06 09:00:00',
        ]);

        // Guest redirected to login
        $this->get('/admin/audit-logs')->assertRedirect('/login');
        $this->get('/admin/audit-logs/data')->assertRedirect('/login');

        // Staff and driver forbidden (403)
        $this->actingAs($staff)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($staff)->get('/admin/audit-logs/data')->assertForbidden();
        $this->actingAs($driver)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($driver)->get('/admin/audit-logs/data')->assertForbidden();

        // Admin gets 200 and DataTables JSON shape
        $this->actingAs($admin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('บันทึกการใช้งานระบบ');

        $dtResponse = $this->actingAs($admin)
            ->getJson('/admin/audit-logs/data?draw=1&start=0&length=20');

        $dtResponse->assertOk()
            ->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data' => [
                    '*' => ['id', 'created_at', 'user_name', 'action', 'subject', 'ip_address', 'old_values', 'new_values'],
                ],
            ]);
        $this->assertSame(2, $dtResponse->json('recordsTotal'));
        $this->assertSame(2, $dtResponse->json('recordsFiltered'));

        // Filter by action and date range
        $filtered = $this->actingAs($admin)
            ->getJson('/admin/audit-logs/data?draw=2&start=0&length=20&action=trip.created&date_from=2026-12-07&date_to=2026-12-07');

        $filtered->assertOk();
        $this->assertSame(1, $filtered->json('recordsFiltered'));
        $this->assertSame('trip.created', $filtered->json('data.0.action'));
    }

    public function test_activity_log_prunable_query_matches_retention_days(): void
    {
        Carbon::setTestNow('2026-12-07 12:00:00');
        config(['activitylog.retention_days' => 30]);

        $oldLog = ActivityLog::create([
            'action' => 'auth.login',
            'created_at' => now()->subDays(31),
        ]);

        $recentLog = ActivityLog::create([
            'action' => 'auth.login',
            'created_at' => now()->subDays(10),
        ]);

        $prunableIds = (new ActivityLog())->prunable()->pluck('id')->all();

        $this->assertContains($oldLog->id, $prunableIds);
        $this->assertNotContains($recentLog->id, $prunableIds);
    }
}
