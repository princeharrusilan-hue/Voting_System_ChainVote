<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Accounts\WhitelistRegistration;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Create an account. Only people on the voter whitelist can register.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        abort_unless(config('voting.self_registration'), 404);

        return view('auth.register');
    }

    public function store(RegisterRequest $request, WhitelistRegistration $registration): RedirectResponse
    {
        ['user' => $user, 'codes' => $codes] = $registration->register($request->validated());

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        // Recovery codes are shown once, on the next page.
        return redirect()->route('account.security')
            ->with('recovery_codes', $codes)
            ->with('status', 'Account created. Save your recovery codes before you continue.');
    }
}
