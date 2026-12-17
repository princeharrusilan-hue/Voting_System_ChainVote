<x-layouts.panel :title="$voter->exists ? 'Edit voter' : 'Add voter'">
    <x-page-header eyebrow="Voters" :title="$voter->exists ? 'Edit voter' : 'Add voter'" />
    <form method="POST" action="{{ $voter->exists ? route('admin.voters.update', $voter) : route('admin.voters.store') }}" class="mt-8 max-w-2xl">
        @csrf
        @if ($voter->exists) @method('PUT') @endif
        <div class="card space-y-6">
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.input name="student_id" label="Student ID" :value="$voter->student_id" required maxlength="32" placeholder="2023-12345" />
                <x-form.input name="name" label="Full name" :value="$voter->name" required maxlength="150" />
            </div>
            <x-form.input name="email" type="email" label="School email" :value="$voter->email" required />
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.input name="course" label="Course" :value="$voter->course" maxlength="100" />
                <x-form.input name="year_level" label="Year level" :value="$voter->year_level" maxlength="20" />
            </div>
            <x-form.input name="password" type="password" :label="$voter->exists ? 'Reset password (optional)' : 'Password (optional)'" autocomplete="new-password"
                hint="{{ $voter->exists ? 'Leave blank to keep the current password.' : 'Leave blank to generate a temporary password.' }} The voter must change it at first sign-in." />
            @unless ($voter->exists)
                <x-form.select name="election_id" label="Add to election (verified)" :options="$elections->pluck('title', 'id')->all()" placeholder="Do not add yet" />
            @endunless
            <x-form.checkbox name="is_active" label="Account active" :checked="$voter->is_active ?? true" hint="Inactive accounts cannot sign in." />
        </div>
        <div class="mt-6 flex gap-3"><x-button>{{ $voter->exists ? 'Save' : 'Add voter' }}</x-button><x-button :href="route('admin.voters.index')" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
