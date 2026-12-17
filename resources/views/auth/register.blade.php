<x-layouts.guest title="Create account">
    <h1 class="text-display-sm font-normal">Create your account</h1>
    <p class="mt-2 text-body">Enter your student ID and full name as they appear on the COMELEC voter list.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf
        <x-form.input name="student_id" label="Student ID" autocomplete="username" required autofocus maxlength="32" placeholder="2023-12345" />
        <x-form.input name="full_name" label="Full name" autocomplete="name" required maxlength="150" placeholder="Juan Dela Cruz" />
        <x-form.input name="email" type="email" label="School email" autocomplete="email" required hint="Used for password reset links." />
        <x-form.input name="password" type="password" label="Password" autocomplete="new-password" required hint="At least 8 characters with letters and numbers." />
        <x-form.input name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" required />
        <x-button class="w-full">Create account</x-button>
    </form>

    <p class="mt-8 text-sm text-muted">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">Sign in</a></p>
</x-layouts.guest>
