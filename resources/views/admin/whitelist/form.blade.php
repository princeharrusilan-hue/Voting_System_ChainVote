<x-layouts.panel :title="$entry->exists ? 'Edit whitelist entry' : 'Add to whitelist'">
    <x-page-header eyebrow="Voter whitelist" :title="$entry->exists ? 'Edit whitelist entry' : 'Add to whitelist'"
        subtitle="The person signs up with this student ID and full name. Name matching ignores capital letters, accents, punctuation and extra spaces." />
    <form method="POST" action="{{ $entry->exists ? route('admin.whitelist.update', $entry) : route('admin.whitelist.store') }}" class="mt-8 max-w-2xl">
        @csrf
        @if ($entry->exists) @method('PUT') @endif
        <div class="card space-y-6">
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.input name="student_id" label="Student ID" :value="$entry->student_id" required maxlength="32" placeholder="2023-12345" />
                <x-form.input name="full_name" label="Full name" :value="$entry->full_name" required maxlength="150" />
            </div>
            <x-form.input name="email" type="email" label="Required email (optional)" :value="$entry->email" hint="Leave blank to let the student use any email. If set, sign-up must use this exact email." />
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.input name="course" label="Course" :value="$entry->course" maxlength="100" />
                <x-form.input name="year_level" label="Year level" :value="$entry->year_level" maxlength="20" />
            </div>
        </div>
        <div class="mt-6 flex gap-3"><x-button>Save</x-button><x-button :href="route('admin.whitelist.index')" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
