<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Election;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(ElectionLifecycle $lifecycle): View
    {
        $bulletin = $lifecycle->bulletin();
        $intended = Str::before(redirect()->getIntendedUrl() ?? '', '?');
        $requested = $bulletin->first(fn (Election $election) => route('ballot.create', $election) === $intended);

        return view('auth.login', ['featured' => $requested ?? $bulletin->first()]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // The election-first homepage links directly to a protected voter ballot.
        $intended = redirect()->getIntendedUrl() ?? '';
        if (! $request->user()->isVoter() && Str::is(url('elections/*/ballot'), Str::before($intended, '?'))) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
