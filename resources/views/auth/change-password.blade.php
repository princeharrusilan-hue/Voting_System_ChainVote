<x-layouts.guest title="Change password">
    <h1 class="text-display-sm font-normal">{{ $forced ? 'Set your own password' : 'Change password' }}</h1>
    <p class="mt-2 text-body">
        {{ $forced ? 'Your account was created with a temporary password. Choose a new one to continue.' : 'Enter your current password, then choose a new one.' }}
    </p>

    @if (session('status'))<x-flash class="mt-6" />@endif

    <form method="POST" action="{{ route('password.change.update') }}" class="mt-8 space-y-5">
        @csrf
        @method('PUT')
        <x-form.input name="current_password" type="password" :label="$forced ? 'Temporary password' : 'Current password'" autocomplete="current-password" required />
        <x-form.input name="password" type="password" label="New password" autocomplete="new-password" required hint="At least 8 characters with letters and numbers." />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />
        <x-button class="w-full">Save password</x-button>
    </form>

    <div class="mt-6 flex items-center justify-between">
        @unless ($forced)
            <a href="{{ route('dashboard') }}" class="btn-text">Cancel</a>
        @endunless
        <form method="POST" action="{{ route('logout') }}" class="ml-auto">
            @csrf
            <button class="text-sm font-semibold text-ink hover:underline">Sign out</button>
        </form>
    </div>
</x-layouts.guest>
