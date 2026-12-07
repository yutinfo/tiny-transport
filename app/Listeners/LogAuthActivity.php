<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;

class LogAuthActivity
{
    public function __construct(private ActivityLogger $activityLogger)
    {
    }

    public function handleLogin(Login $event): void
    {
        $user = $event->user;
        $subject = $user instanceof Model ? $user : null;

        $this->activityLogger->log(
            'auth.login',
            $subject,
            [],
            [
                'username' => $user->username ?? null,
                'guard' => $event->guard,
            ],
            'เข้าสู่ระบบ',
            $user?->getAuthIdentifier() !== null ? (int) $user->getAuthIdentifier() : null
        );
    }

    public function handleFailed(Failed $event): void
    {
        $user = $event->user;
        $subject = $user instanceof Model ? $user : null;
        $username = $event->credentials['username'] ?? $event->credentials['email'] ?? null;

        $this->activityLogger->log(
            'auth.login_failed',
            $subject,
            [],
            [
                'username' => $username,
                'guard' => $event->guard,
            ],
            'เข้าสู่ระบบไม่สำเร็จ',
            null
        );
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user;
        $subject = $user instanceof Model ? $user : null;

        $this->activityLogger->log(
            'auth.logout',
            $subject,
            [],
            [
                'username' => $user->username ?? null,
                'guard' => $event->guard,
            ],
            'ออกจากระบบ',
            $user?->getAuthIdentifier() !== null ? (int) $user->getAuthIdentifier() : null
        );
    }

    public function handleLockout(Lockout $event): void
    {
        $username = $event->request->input('username') ?? $event->request->input('email');

        $this->activityLogger->log(
            'auth.lockout',
            null,
            [],
            [
                'username' => $username,
            ],
            'บัญชีถูกล็อกชั่วคราวจากการพยายามเข้าสู่ระบบหลายครั้ง',
            null
        );
    }

    /**
     * Register the listeners for the subscriber.
     *
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Logout::class => 'handleLogout',
            Lockout::class => 'handleLockout',
        ];
    }
}
