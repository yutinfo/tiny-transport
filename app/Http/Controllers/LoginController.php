<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $this->ensureIsNotRateLimited($request);

        $credentials = $request->getCredentials();
        if(!Auth::validate($credentials)):
            RateLimiter::hit($this->throttleKey($request));
            // Auth::validate() fires no auth events; dispatch Failed so the
            // audit log records the attempt (never the password).
            event(new Failed('web', Auth::getProvider()->retrieveByCredentials($credentials), Arr::except($credentials, ['password'])));

            return redirect()->to('/login')
                ->withErrors(trans('auth.failed'));
        endif;

        $user = Auth::getProvider()->retrieveByCredentials($credentials);
        if($user->status !== 'active'){
            RateLimiter::hit($this->throttleKey($request));
            event(new Failed('web', $user, Arr::except($credentials, ['password'])));

            return redirect()->to('/login')
            ->withErrors(trans('auth.failed'));
        }

        Auth::login($user);
        $request->session()->regenerate();
        RateLimiter::clear($this->throttleKey($request));


        return $this->authenticated($request, $user);
    }

    protected function authenticated(Request $request, $user)
    {
        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->isDriver()) {
            return redirect()->intended(route('driver.dashboard'));
        }

        return redirect()->intended(route('admin.orders.create'));
    }

    protected function ensureIsNotRateLimited(LoginRequest $request)
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'username' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(LoginRequest $request)
    {
        return Str::lower($request->input('username')).'|'.$request->ip();
    }

}
