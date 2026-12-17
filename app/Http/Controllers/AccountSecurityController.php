<?php

namespace App\Http\Controllers;

use App\Services\Accounts\RecoveryCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account security: change password and manage recovery codes.
 */
class AccountSecurityController extends Controller
{
    public function show(Request $request, RecoveryCodeService $recovery): View
    {
        return view('auth.security', [
            'remaining' => $recovery->remaining($request->user()),
            'codes' => $request->session()->get('recovery_codes'),
        ]);
    }

    public function regenerate(Request $request, RecoveryCodeService $recovery): RedirectResponse
    {
        $request->validateWithBag('codes', ['current_password' => ['required', 'current_password']]);

        $codes = $recovery->generate($request->user());

        return redirect()->route('account.security')
            ->with('recovery_codes', $codes)
            ->with('status', 'New recovery codes created. Your old codes no longer work.');
    }
}
