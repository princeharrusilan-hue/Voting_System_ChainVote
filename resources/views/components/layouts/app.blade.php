{{-- Public + voter layout: white top nav (64px, hairline), footer, chat widget. --}}
@props(['title' => null, 'chat' => true, 'chatRaised' => false, 'compact' => false])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-site-icons />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="voter-site flex min-h-screen flex-col">
    <a href="#main" class="skip-link">Skip to content</a>

    <header class="sticky top-0 z-40 border-b border-hairline bg-canvas" x-data="{ menu: false }" @keydown.escape="if (menu) { menu = false; $refs.menuToggle.focus() }">
        <div class="public-nav mx-auto flex h-16 max-w-6xl items-center justify-between gap-2 px-4 sm:gap-6 sm:px-6">
            <x-brand />

            <nav class="hidden items-center gap-7 text-sm font-medium text-ink md:flex" aria-label="Main">
                <a href="{{ route('verify.show') }}" class="hover:text-primary {{ request()->routeIs('verify.*') ? 'text-primary' : '' }}">Verify receipt</a>
                <a href="{{ route('results.index') }}" class="hover:text-primary {{ request()->routeIs('results.*') ? 'text-primary' : '' }}">Results</a>
                <a href="{{ route('home') }}#how-it-works" class="hover:text-primary">How it works</a>
            </nav>

            <div class="flex min-w-0 items-center gap-2">
                @auth
                    <div class="relative min-w-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.accountButton.focus()">
                        <button type="button" class="account-trigger btn btn-secondary btn-sm" x-ref="accountButton" @click="open = !open" :aria-expanded="open">
                            <span class="max-w-[clamp(3rem,calc(100vw_-_16.3rem),10rem)] truncate sm:max-w-[10rem]">{{ auth()->user()->name }}</span>
                            <svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-56 rounded-lg border border-hairline bg-canvas p-2 shadow-soft">
                            <p class="px-3 pt-1 pb-2 text-xs text-muted">{{ auth()->user()->role->label() }}</p>
                            <a href="{{ route('dashboard') }}" class="block rounded-sm px-3 py-2 text-sm text-ink hover:bg-surface-soft">{{ auth()->user()->isVoter() ? 'My elections' : 'Dashboard' }}</a>
                            <a href="{{ route('account.security') }}" class="block rounded-sm px-3 py-2 text-sm text-ink hover:bg-surface-soft">Account security</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="block w-full rounded-sm px-3 py-2 text-left text-sm text-ink hover:bg-surface-soft">Sign out</button>
                            </form>
                        </div>
                    </div>
                @else
                    @if (config('voting.self_registration'))
                        <a href="{{ route('register') }}" class="hidden text-sm font-semibold text-ink hover:text-primary sm:inline">Create account</a>
                    @endif
                    <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Sign in</a>
                @endauth
                @if ($chat && request()->routeIs('ballot.*'))
                    <button type="button" class="mobile-help" @click="$dispatch('open-help')" aria-haspopup="dialog">Help</button>
                @endif
                <button type="button" class="menu-toggle btn btn-secondary btn-sm md:hidden" x-ref="menuToggle" @click="menu = !menu" :aria-expanded="menu" aria-controls="mobile-navigation" aria-label="Menu">
                    <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 4h12M2 8h12M2 12h12" stroke="currentColor" stroke-width="1.6"/></svg>
                </button>
            </div>
        </div>
        <nav id="mobile-navigation" @click.outside="if (! $event.target.closest('.menu-toggle')) menu = false" x-show="menu" x-cloak class="border-t border-hairline px-4 py-3 md:hidden" aria-label="Mobile">
            @auth
                <a href="{{ route('dashboard') }}" class="block py-2 text-ink">{{ auth()->user()->isVoter() ? 'My elections' : 'Dashboard' }}</a>
                <a href="{{ route('account.security') }}" class="block py-2 text-ink">Account security</a>
            @endauth
            @if ($chat)<button type="button" class="block py-2 text-ink" @click="menu = false; $dispatch('open-help')">Election help</button>@endif
            @guest @if (config('voting.self_registration'))<a href="{{ route('register') }}" class="block py-2 text-ink">Create account</a>@endif @endguest
            <a href="{{ route('verify.show') }}" class="block py-2 text-ink">Verify receipt</a>
            <a href="{{ route('results.index') }}" class="block py-2 text-ink">Results</a>
            <a href="{{ route('home') }}" class="block py-2 text-ink">Election bulletin</a>
            <a href="{{ route('home') }}#how-it-works" @click="menu = false" class="block py-2 text-ink">How it works</a>
            @auth<form method="POST" action="{{ route('logout') }}">@csrf<button class="block py-2 text-ink">Sign out</button></form>@endauth
        </nav>
    </header>

    <main id="main" class="flex-1" x-data>
        @if (session('status') || session('error') || $errors->has('status'))
            <div class="mx-auto max-w-6xl px-4 pt-6 sm:px-6"><x-flash /></div>
        @endif
        {{ $slot }}
    </main>

    @if (request()->routeIs('home'))
    <footer class="bg-canvas">
        <div class="mesh-rule h-1" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-[1.6fr_1fr_1fr_1fr]">
            <div>
                <x-brand />
                <p class="mt-4 max-w-xs text-sm text-body">Blockchain-backed elections for the {{ config('voting.organization') }}, run by the {{ config('voting.commission') }}.</p>
            </div>
            <nav aria-label="Voting">
                <p class="eyebrow">Voting</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('dashboard') }}" class="text-body hover:text-primary">My ballot</a></li>
                    <li><a href="{{ route('verify.show') }}" class="text-body hover:text-primary">Verify a receipt</a></li>
                    <li><a href="{{ route('results.index') }}" class="text-body hover:text-primary">Results</a></li>
                </ul>
            </nav>
            <nav aria-label="Account">
                <p class="eyebrow">Account</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @auth
                        <li><a href="{{ route('account.security') }}" class="text-body hover:text-primary">Account security</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="text-body hover:text-primary">Sign in</a></li>
                        @if (config('voting.self_registration'))<li><a href="{{ route('register') }}" class="text-body hover:text-primary">Create account</a></li>@endif
                        <li><a href="{{ route('password.request') }}" class="text-body hover:text-primary">Forgot password</a></li>
                    @endauth
                </ul>
            </nav>
            <div>
                <p class="eyebrow">About</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('home') }}#how-it-works" class="text-body hover:text-primary">How it works</a></li>
                    <li class="text-body">Ballots are anonymous and sealed in a hash-linked chain.</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-hairline">
            <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-muted sm:px-6">© {{ now()->year }} {{ config('voting.commission') }} · {{ config('voting.organization') }}</p>
        </div>
    </footer>
    @else
    <footer class="simple-footer"><div class="senate-shell"><span>{{ config('app.name') }} · COMELEC</span>@unless(request()->routeIs('verify.*'))<a href="{{ route('verify.show') }}">Verify receipt</a>@endunless</div></footer>
    @endif

    @if ($chat)
        <x-chat-widget :raised="$chatRaised" />
    @endif
</body>
</html>
