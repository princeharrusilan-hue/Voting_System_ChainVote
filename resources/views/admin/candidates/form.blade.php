<x-layouts.panel :title="$candidate->exists ? 'Edit candidate' : 'Add profile'">
    <x-page-header :eyebrow="$position->election->title.' · '.$position->title" :title="$candidate->exists ? 'Edit candidate' : 'Add profile'" />
    <form method="POST" enctype="multipart/form-data"
          action="{{ $candidate->exists ? route('admin.candidates.update', $candidate) : route('admin.positions.candidates.store', $position) }}" class="mt-8 max-w-2xl">
        @csrf
        @if ($candidate->exists) @method('PUT') @endif
        <div class="card space-y-6">
            <x-form.input name="name" label="Full name" :value="$candidate->name" required maxlength="150" />
            <div>
                <x-form.input name="party_list" label="Party-list (optional)" :value="$candidate->party_list" maxlength="100" list="party-lists" aria-describedby="party-list-hint" />
                <p id="party-list-hint" class="help">Use an existing name or enter a new one. Enter Independent if the candidate runs independently.</p>
                <datalist id="party-lists">
                    @foreach ($partyLists as $partyList)<option value="{{ $partyList }}"></option>@endforeach
                </datalist>
            </div>
            <div class="grid gap-6 sm:grid-cols-3">
                <x-form.input name="course" label="Course" :value="$candidate->course" maxlength="100" placeholder="BSIT" />
                <x-form.input name="year_level" label="Year" :value="$candidate->year_level" maxlength="20" placeholder="3" />
                <x-form.input name="ballot_number" type="number" label="Ballot no." :value="$candidate->ballot_number" min="1" max="999" required
                    :readonly="$candidate->exists && $position->election->structureLocked()" />
            </div>
            <div class="flex items-center gap-4">
                @if ($candidate->exists)<x-avatar :candidate="$candidate" :size="64" />@endif
                <div class="flex-1">
                    <x-form.file name="photo" label="Candidate photo" hint="JPG, PNG or WEBP, up to {{ config('voting.uploads.photo_max_kb') / 1024 }} MB. A square photo works best." />
                </div>
            </div>
            @if ($candidate->photo_path)
                <x-form.checkbox name="remove_photo" label="Remove current photo" />
            @endif
            @unless ($candidate->exists)
                <x-form.input name="platform_title" label="Platform" maxlength="150" placeholder="e.g. Longer library hours" />
                <x-form.textarea name="platform_description" label="Platform details" rows="2" maxlength="1000" />
                <x-form.textarea name="favor_text" label="In Favor" rows="2" maxlength="2000" hint="One point per line." />
                <x-form.textarea name="against_text" label="Not in Favor" rows="2" maxlength="2000" hint="One point per line." />
            @endunless
        </div>
        <div class="mt-6 flex gap-3"><x-button>{{ $candidate->exists ? 'Save changes' : 'Add profile' }}</x-button><x-button :href="route('admin.elections.show', $position->election_id)" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
