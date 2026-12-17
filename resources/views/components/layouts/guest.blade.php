@props(['title' => null, 'showNotice' => true])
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
<body class="guest-site min-h-screen bg-canvas" x-data>
    <a href="#main" class="skip-link">Skip to content</a>
    <div @class(['grid min-h-screen', 'lg:grid-cols-[1.05fr_1fr]' => $showNotice])>
        @if ($showNotice)
        <aside class="guest-art mesh relative hidden overflow-hidden px-12 py-12 lg:flex lg:flex-col lg:justify-between">
            <x-brand />
            <div class="max-w-md">
                @isset($notice)
                    <div class="guest-notice">{{ $notice }}</div>
                @else
                    <h2 class="text-display-lg font-normal text-ink">Every vote, sealed in a chain.</h2>
                    <p class="mt-5 text-ink-secondary">Ballots are stored without names, grouped into blocks, and linked by SHA-256 hashes. Any change to a recorded vote is detected.</p>
                @endisset
            </div>
            {{-- Layered block cards, the dark-hero signature pattern --}}
            <div class="ledger-illustration relative h-56" aria-hidden="true">
                <div class="absolute bottom-0 left-10 w-80 rotate-[-4deg] rounded-xl bg-surface-dark-elevated p-6 text-white opacity-80">
                    <p class="eyebrow text-on-dark-soft">Block #11</p>
                    <p class="mt-3 font-mono text-[13px] text-on-dark-soft">0000a3f9…c17e02</p>
                </div>
                <div class="absolute bottom-[18px] left-0 w-80 rounded-xl bg-surface-dark p-6 text-white shadow-modal">
                    <div class="flex items-center justify-between">
                        <p class="eyebrow text-on-dark-soft">Block #12</p>
                        <span class="badge bg-white/10 text-white"><span class="dot bg-valid-dark"></span>Valid</span>
                    </div>
                    <dl class="mt-4 space-y-2 font-mono text-[13px]">
                        <div class="flex justify-between gap-4"><dt class="text-on-dark-soft">prev</dt><dd>0000a3f9…c17e02</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-on-dark-soft">hash</dt><dd>00007be1…9d40aa</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-on-dark-soft">ballots</dt><dd>10</dd></div>
                    </dl>
                </div>
            </div>
        </aside>
        @endif

        <main id="main" class="flex flex-col px-4 py-8 sm:px-10">
            <div @class(['flex items-center justify-between', 'lg:justify-end' => $showNotice])>
                <x-brand :class="$showNotice ? 'lg:hidden' : ''" />
                <a href="{{ route('verify.show') }}" class="text-sm font-medium text-ink hover:text-primary">Verify a receipt</a>
            </div>
            <div @class(['guest-form mx-auto flex w-full flex-1 flex-col justify-center py-10', 'max-w-sm' => $showNotice, 'max-w-xl' => ! $showNotice])>
                @isset($notice)
                    <div class="guest-notice mb-6 lg:hidden">{{ $notice }}</div>
                @endisset
                {{ $slot }}
                <div class="guest-links mt-5 flex flex-wrap gap-x-5">
                    <a class="quiet-link" href="{{ route('home') }}">Election bulletin</a>
                    <button type="button" class="quiet-link" @click="$dispatch('open-help')" aria-haspopup="dialog">Election help</button>
                </div>
            </div>
        </main>
    </div>
    <x-chat-widget />
</body>
</html>
