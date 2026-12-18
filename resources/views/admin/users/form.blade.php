<x-layouts.panel :title="$user->exists ? 'Edit staff' : 'Add staff'">
    <x-page-header eyebrow="Staff accounts" :title="$user->exists ? 'Edit staff account' : 'Add staff account'" />
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="mt-8 max-w-2xl">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="card space-y-6">
            <x-form.input name="name" label="Full name" :value="$user->name" required />
            <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
            <x-form.select name="role" label="Role" :options="['comelec' => 'COMELEC Officer', 'admin' => 'Administrator']" :value="$user->role?->value"
                :disabled="$user->is(auth()->user())" />
            <x-form.input name="password" type="password" :label="$user->exists ? 'Reset password (optional)' : 'Temporary password'" autocomplete="new-password"
                :required="! $user->exists" hint="They must change it at first sign-in." />
            <x-form.checkbox name="is_active" label="Account active" :checked="$user->is_active ?? true" />
        </div>
        @if ($user->is(auth()->user()))<input type="hidden" name="role" value="{{ $user->role->value }}">@endif
        <div class="mt-6 flex gap-3"><x-button>Save</x-button><x-button :href="route('admin.users.index')" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
