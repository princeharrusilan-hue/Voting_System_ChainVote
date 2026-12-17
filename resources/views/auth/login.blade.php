<x-layouts.guest title="Sign in">
    <x-slot:notice>
        @if ($featured)
            <x-election-status :election="$featured" />
            <h2>{{ $featured->title }}</h2>
            <p><x-election-schedule :election="$featured" /></p>
        @else
            <h2>No election is open right now.</h2>
        @endif
    </x-slot:notice>
    <h1 class="auth-title">Sign in</h1>
    @if (session('status'))<x-flash class="mt-4" />@endif

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
        @csrf
        <x-form.input name="login" label="Student ID or email" autocomplete="username" autocapitalize="none" required />
        <x-form.input name="password" type="password" label="Password" autocomplete="current-password" required />
        <div class="flex flex-wrap items-center justify-between gap-x-3 text-sm">
            <label class="inline-flex min-h-11 items-center gap-2"><input type="checkbox" name="remember" class="checkbox"> Keep me signed in</label>
            <a href="{{ route('password.request') }}" class="quiet-link inline-flex min-h-11 items-center">Forgot password?</a>
        </div>
        <x-button class="w-full">Sign in</x-button>
    </form>
    <div class="auth-register">
        @if (config('voting.self_registration'))
            <a class="quiet-link" href="{{ route('register') }}">Create an account</a>
            <p>For students on the COMELEC voter list.</p>
        @else
            <p>Contact COMELEC if you need a voter account.</p>
        @endif
    </div>
</x-layouts.guest>
