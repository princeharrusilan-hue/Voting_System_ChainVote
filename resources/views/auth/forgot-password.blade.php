<x-layouts.guest title="Forgot password">
    <h1 class="text-display-sm font-normal">Recover your account</h1>
    <p class="mt-2 text-body">Choose how you want to reset your password.</p>

    @if (session('status'))<x-flash class="mt-6" />@endif

    @php $initialMethod = $errors->has('email') || session('status') ? 'email' : 'code'; @endphp
    <div class="recovery-methods mt-8" x-data="{ method: @js($initialMethod) }">
        <div class="recovery-tabs grid grid-cols-2 gap-1 rounded-full bg-surface-strong p-1" role="tablist"
             aria-label="Password reset method" data-method="{{ $initialMethod }}" :data-method="method">
            <button type="button" role="tab" :aria-selected="method === 'email'" @click="method = 'email'"
                    class="h-10 rounded-full text-sm font-semibold" :class="method === 'email' ? 'text-ink' : 'text-body'">Email link</button>
            <button type="button" role="tab" :aria-selected="method === 'code'" @click="method = 'code'"
                    class="h-10 rounded-full text-sm font-semibold" :class="method === 'code' ? 'text-ink' : 'text-body'">Recovery code</button>
        </div>

        {{-- Method 1: email reset link --}}
        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" x-show="method === 'email'" x-cloak>
            @csrf
            <p class="text-sm text-body">We will send a reset link to your school email.</p>
            <x-form.input name="email" type="email" label="School email" autocomplete="email" required />
            <x-button class="w-full">Send reset link</x-button>
        </form>

        {{-- Method 2: one-time recovery code --}}
        <form method="POST" action="{{ route('password.recovery') }}" class="mt-6 space-y-5" x-show="method === 'code'" x-cloak>
            @csrf
            <p class="text-sm text-body">Use one of the recovery codes you saved when you created your account. Each code works once.</p>
            <div>
                <label for="login" class="label">Student ID or email</label>
                <input id="login" name="login" value="{{ old('login') }}" class="input" autocomplete="username" required>
                @error('login', 'recovery')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="recovery_code" class="label">Recovery code</label>
                <input id="recovery_code" name="recovery_code" class="input font-mono uppercase tracking-wider" autocomplete="one-time-code" placeholder="ABCDE-FGH23" required>
                @error('recovery_code', 'recovery')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="new_password" class="label">New password</label>
                <input id="new_password" name="password" type="password" class="input" autocomplete="new-password" required>
                <p class="help">At least 8 characters with letters and numbers.</p>
                @error('password', 'recovery')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="new_password_confirmation" class="label">Confirm new password</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required>
            </div>
            <x-button class="w-full">Reset password</x-button>
        </form>
    </div>

    <p class="mt-8 text-sm text-muted">No email access and no recovery codes? Visit the COMELEC office with your school ID.</p>
    <a href="{{ route('login') }}" class="btn-text mt-4">Back to sign in</a>
</x-layouts.guest>
