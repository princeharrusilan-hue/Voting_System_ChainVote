<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Accounts\RecoveryCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Recovery method 2 (works without email): reset a password with a
 * one-time recovery code. 5 attempts per 10 minutes per login + IP.
 */
class RecoveryCodeResetController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 600;

    public function store(Request $request, RecoveryCodeService $recovery): RedirectResponse
    {
        $data = $request->validateWithBag('recovery', [
            'login' => ['required', 'string', 'max:255'],
            'recovery_code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $key = 'recovery:'.Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'recovery_code' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).',
            ])->errorBag('recovery');
        }

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'student_id';
        $user = User::where($field, trim($data['login']))->where('is_active', true)->first();

        if (! $user || ! $recovery->consume($user, $data['recovery_code'])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'recovery_code' => 'That recovery code is not valid for this account, or it was already used.',
            ])->errorBag('recovery');
        }

        RateLimiter::clear($key);

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $left = $recovery->remaining($user);

        return redirect()->route('login')->with('status', "Password reset. You have {$left} recovery code(s) left.".($left <= 2 ? ' Generate new ones from Account security after you sign in.' : ''));
    }
}
