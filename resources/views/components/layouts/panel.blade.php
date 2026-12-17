{{-- Admin / COMELEC layout: 240px sidebar + content. Collapses to a top sheet under 1024px. --}}
@props(['title' => null])
@php
    $user = auth()->user();
    $link = fn (string $route, string $label, string $pattern, array $params = []) => [
        'href' => route($route, $params), 'label' => $label, 'active' => request()->routeIs(...explode('|', $pattern)),
    ];
    $groups = [];
    if ($user->isAdmin()) {
        $groups['Administration'] = array_filter([
            $link('admin.dashboard', 'Dashboard', 'admin.dashboard'),
            $link('admin.elections.index', 'Elections', 'admin.elections.*|admin.positions.*|admin.candidates.*'),
            $link('admin.voters.index', 'Voters', 'admin.voters.*'),
        ]);
        $adminTools = array_filter([
            $link('admin.whitelist.index', 'Voter whitelist', 'admin.whitelist.*'),
            $link('admin.users.index', 'Staff accounts', 'admin.users.*'),
            $navElection ? $link('admin.chain.index', 'Blockchain explorer', 'admin.chain.*', [$navElection]) : null,
            $link('admin.tamper.index', 'Tamper demo', 'admin.tamper.*'),
            $link('admin.audit-logs.index', 'Audit log', 'admin.audit-logs.*'),
        ]);
    }
    $groups['COMELEC'] = array_filter([
        $link('comelec.dashboard', $user->isAdmin() ? 'COMELEC dashboard' : 'Dashboard', 'comelec.dashboard'),
        $navElection ? $link('comelec.candidates.index', 'Candidates & platforms', 'comelec.candidates.*|comelec.experiences.*|comelec.platforms.*', [$navElection]) : null,
    ]);
    $groups['More tools'] = array_merge($adminTools ?? [], array_filter([
        $navElection ? $link('comelec.schedule.edit', 'Schedule', 'comelec.schedule.*', [$navElection]) : null,
        $navElection ? $link('comelec.theme.election.edit', 'Background themes', 'comelec.theme.*', [$navElection]) : null,
        $link('comelec.faqs.index', 'Chatbot FAQs', 'comelec.faqs.*'),
        $link('comelec.chat-logs.index', 'Chat logs', 'comelec.chat-logs.*'),
    ]));
@endphp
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
<body class="staff-site min-h-screen bg-canvas" x-data="{ nav: false }">
    <a href="#main" class="skip-link">Skip to content</a>

    <div class="lg:grid lg:min-h-screen lg:grid-cols-[240px_1fr]">
        <aside @keydown.escape="if (nav) { nav = false; $refs.navButton.focus() }" class="border-b border-hairline bg-canvas lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto lg:border-r lg:border-b-0">
            <div class="flex h-16 items-center justify-between px-5">
                <x-brand />
                <button type="button" class="btn btn-secondary btn-sm lg:hidden" x-ref="navButton" @click="nav = !nav" :aria-expanded="nav" aria-controls="staff-nav" aria-label="Menu">Menu</button>
            </div>
            <nav id="staff-nav" class="px-3 pb-6 lg:block" :class="nav ? 'block' : 'hidden'" aria-label="Panel">
                @foreach ($groups as $heading => $items)
                    @if ($items)
                        @php $secondary = $heading === 'More tools'; @endphp
                        @if ($secondary)
                            <details class="staff-nav-extra" @if (collect($items)->contains('active', true)) open @endif><summary>{{ $heading }}</summary>
                        @else
                            <p class="eyebrow px-3 pt-5 pb-2">{{ $heading }}</p>
                        @endif
                        @foreach ($items as $item)
                            <a href="{{ $item['href'] }}"
                               class="block rounded-sm px-3 py-2 text-sm {{ $item['active'] ? 'bg-primary-tint font-semibold text-primary' : 'text-body hover:bg-surface-soft hover:text-ink' }}"
                               @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @endforeach
                        @if ($secondary)</details>@endif
                    @endif
                @endforeach
                <p class="eyebrow px-3 pt-5 pb-2">Public</p>
                <a href="{{ route('home') }}" class="block rounded-sm px-3 py-2 text-sm text-body hover:bg-surface-soft hover:text-ink">Voter site</a>
                <a href="{{ route('results.index') }}" class="block rounded-sm px-3 py-2 text-sm text-body hover:bg-surface-soft hover:text-ink">Results</a>
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-hairline pt-3 lg:hidden">
                    <a href="{{ route('account.security') }}" class="btn btn-secondary btn-sm">{{ $user->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-secondary btn-sm">Sign out</button></form>
                </div>
            </nav>
        </aside>

        <div class="min-w-0">
            <header class="hidden h-16 items-center justify-end lg:flex gap-3 border-b border-hairline px-4 sm:px-8">
                <span class="hidden text-sm text-muted sm:inline">{{ $user->role->label() }}</span>
                <a href="{{ route('account.security') }}" class="btn btn-secondary btn-sm">{{ $user->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-secondary btn-sm">Sign out</button>
                </form>
            </header>
            <main id="main" class="mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-10">
                <x-flash class="mb-6" />
                {{ $slot }}
            </main>
        </div>
    </div>
    <x-staff-confirmation />
</body>
</html>
