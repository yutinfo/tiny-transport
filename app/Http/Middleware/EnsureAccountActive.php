<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Account status is otherwise only checked at login, so a user who is set to
 * inactive/banned (or a driver whose master record is deactivated) would keep
 * working until their session expired. End the session on the next request.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'active') {
            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'บัญชีนี้ถูกปิดการใช้งาน');
            }

            return redirect()->route('login.show')
                ->withErrors(['username' => 'บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบ']);
        }

        return $next($request);
    }
}
