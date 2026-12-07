<?php

namespace Tests\Feature;

use App\Http\Controllers\TripExportController;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = User::ROLE_ADMIN, array $overrides = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge([
            'username' => "sec-{$role}-{$n}",
            'password' => 'password',
            'name' => 'Sec',
            'last_name' => 'Test',
            'email' => "sec-{$role}-{$n}@example.com",
            'status' => 'active',
            'role_name' => $role,
        ], $overrides));
    }

    public function test_responses_carry_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy');
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        // HSTS is only sent over HTTPS.
        $this->assertFalse($response->headers->has('Strict-Transport-Security'));
    }

    public function test_inactive_user_is_logged_out(): void
    {
        $user = $this->makeUser(User::ROLE_ADMIN, ['status' => 'inactive']);

        $this->actingAs($user)->get('/admin/orders')->assertRedirect(route('login.show'));
        $this->assertGuest();
    }

    public function test_driver_token_cannot_use_admin_api(): void
    {
        Sanctum::actingAs($this->makeUser(User::ROLE_DRIVER));

        $this->getJson('/api/trips')->assertForbidden();
        $this->getJson('/api/order')->assertForbidden();
    }

    public function test_staff_token_can_use_admin_api(): void
    {
        Sanctum::actingAs($this->makeUser('staff'));

        $this->getJson('/api/trips')->assertOk();
    }

    public function test_csv_cells_that_start_a_formula_are_neutralised(): void
    {
        $method = new \ReflectionMethod(TripExportController::class, 'putRow');
        $handle = fopen('php://memory', 'w+');

        $method->invoke(app(TripExportController::class), $handle, [
            '=HYPERLINK("http://evil")', '+1+1', '-2+3', '@SUM(A1)', "\tx", 'ปกติ', '-125.50', 42,
        ]);

        rewind($handle);
        $row = fgetcsv($handle, null, ',', '"', '\\');
        fclose($handle);

        $this->assertSame([
            "'=HYPERLINK(\"http://evil\")", "'+1+1", "'-2+3", "'@SUM(A1)", "'\tx", 'ปกติ', '-125.50', '42',
        ], $row);
    }

    public function test_datatable_page_size_is_capped(): void
    {
        $admin = $this->makeUser();
        DB::table('activity_logs')->insert(array_fill(0, 205, [
            'action' => 'test.row',
            'created_at' => now(),
        ]));

        $response = $this->actingAs($admin)->getJson('/admin/audit-logs/data?draw=1&start=0&length=-1');

        $response->assertOk();
        $this->assertCount(200, $response->json('data'));
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $admin = $this->makeUser();

        $this->actingAs($admin)->post('/admin/users/store', [
            'username' => 'weakling',
            'password' => 'password',
            'name' => 'Weak',
            'last_name' => 'Pass',
            'email' => 'weak@example.com',
            'status' => 'active',
            'role_name' => 'staff',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['username' => 'weakling']);
    }

    public function test_login_is_throttled_per_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['username' => "nobody{$i}", 'password' => 'wrong'])
                ->assertStatus(302);
        }

        $this->post('/login', ['username' => 'nobody-final', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public function test_password_mutator_does_not_double_hash(): void
    {
        $user = $this->makeUser();
        $hash = $user->password;

        $user->password = $hash;
        $user->save();

        $this->assertSame($hash, $user->fresh()->password);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_failed_login_is_written_to_the_audit_log(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['username' => $user->username, 'password' => 'not-it']);

        $log = ActivityLog::where('action', 'auth.login_failed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->username, $log->new_values['username'] ?? null);
        $this->assertStringNotContainsString('not-it', json_encode($log->new_values));
    }

    public function test_create_admin_command_creates_an_active_admin(): void
    {
        $this->artisan('user:create-admin', ['username' => 'boss', '--email' => 'boss@example.com'])
            ->expectsQuestion('Password (min 8, letters and numbers)', 'Strong123')
            ->expectsQuestion('Confirm password', 'Strong123')
            ->assertSuccessful();

        $boss = User::where('username', 'boss')->first();
        $this->assertNotNull($boss);
        $this->assertSame(User::ROLE_ADMIN, $boss->role_name);
        $this->assertSame('active', $boss->status);
        $this->assertTrue(Hash::check('Strong123', $boss->password));
    }

    public function test_create_admin_command_rejects_a_weak_password(): void
    {
        $this->artisan('user:create-admin', ['username' => 'boss2', '--email' => 'boss2@example.com'])
            ->expectsQuestion('Password (min 8, letters and numbers)', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['username' => 'boss2']);
    }
}
