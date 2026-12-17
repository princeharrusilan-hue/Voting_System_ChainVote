<x-layouts.guest title="Choose a new password">
    <h1 class="text-display-sm font-normal">Choose a new password</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" type="email" label="School email" :value="$request->email" autocomplete="username" required />
        <x-form.input name="password" type="password" label="New password" autocomplete="new-password" required hint="At least 8 characters with letters and numbers." />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />
        <x-button class="w-full">Reset password</x-button>
    </form>
</x-layouts.guest>
