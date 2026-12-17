<x-layouts.guest title="Confirm password">
    <h1 class="text-display-sm font-normal">Confirm your password</h1>
    <p class="mt-2 text-body">This is a secure area. Please confirm your password to continue.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <x-form.input name="password" type="password" label="Password" autocomplete="current-password" required />
        <x-button class="w-full">Confirm</x-button>
    </form>
</x-layouts.guest>
