<x-layouts.guest title="Account security" :show-notice="false">
    @php $dashboardLabel = auth()->user()->isVoter() ? 'My elections' : 'Dashboard'; @endphp
    <h1 class="auth-title">Account security</h1>
    <p class="mt-2 text-body">{{ auth()->user()->name }} · <span class="mono">{{ auth()->user()->student_id ?? auth()->user()->email }}</span></p>

    @if (session('status'))<x-flash class="mt-6" />@endif

    @if ($codes)
        @php $recoveryText = \App\Services\VoterDocuments::recoveryCodes($codes); @endphp
        <section class="recovery-ticket mt-8" x-data="copyable(@js(implode("\n", $codes)))">
            <h2 class="section-title">Password recovery codes</h2>
            <p class="mt-2 text-sm text-body">Save these codes before leaving this page. Each code can reset your password once.</p>
            <ol class="recovery-code-list">
                @foreach ($codes as $code)<li><span aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><code>{{ $code }}</code></li>@endforeach
            </ol>
            <div class="mt-6 flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary btn-sm"
                        @click="downloadText('chainvote-recovery-codes.txt', @js($recoveryText))">Download recovery codes</button>
                <button type="button" class="btn btn-secondary btn-sm" @click="copy()"><span aria-live="polite" x-text="copied ? 'Copied' : 'Copy codes'">Copy codes</span></button>
            </div>
            <p class="mt-3 text-sm text-body" x-cloak x-show="copyFailed" role="status">Select the codes to copy them, or use Download recovery codes.</p>
        </section>
        <a class="account-return quiet-link" href="{{ route('dashboard') }}">{{ $dashboardLabel }}</a>
    @else
        <section class="account-section mt-6">
            <h2>Password recovery codes</h2>
            <p class="mt-1 text-sm text-body">
                You have <span class="mono text-ink">{{ $remaining }}</span> unused recovery code{{ $remaining === 1 ? '' : 's' }}.
                {{ $remaining === 0 ? 'Save a set to reset your password without email.' : 'Creating a new set replaces the old codes.' }}
            </p>
            <form method="POST" action="{{ route('account.recovery-codes') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="current_password" class="label">Confirm with your password</label>
                    <input id="current_password" name="current_password" type="password" class="input bg-canvas" autocomplete="current-password" required>
                    @error('current_password', 'codes')<p class="error">{{ $message }}</p>@enderror
                </div>
                <x-button size="sm">{{ $remaining === 0 ? 'Create recovery codes' : 'Create new codes' }}</x-button>
            </form>
        </section>

        <div class="account-links">
            <a class="quiet-link" href="{{ route('password.change') }}">Change password</a>
            <a class="quiet-link" href="{{ route('dashboard') }}">{{ $dashboardLabel }}</a>
        </div>
    @endif
</x-layouts.guest>
