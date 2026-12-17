<x-layouts.panel :title="$position->exists ? 'Edit position' : 'Add position'">
    <x-page-header :eyebrow="$election->title" :title="$position->exists ? 'Edit position' : 'Add position'" />
    <form method="POST" action="{{ $position->exists ? route('admin.positions.update', $position) : route('admin.elections.positions.store', $election) }}" class="mt-8 max-w-2xl">
        @csrf
        @if ($position->exists) @method('PUT') @endif
        <div class="card space-y-6">
            <x-form.input name="title" label="Position title" :value="$position->title" required maxlength="100" placeholder="e.g. President or Senator" />
            <x-form.input name="seats" type="number" label="Number of winners" :value="$position->seats ?? 1" min="1" max="50" required
                hint="1 for positions like President. More than 1 for positions like Senator: each voter may choose up to this many candidates, and the top this-many by votes win." />
            <x-form.input name="sort_order" type="number" label="Order on the ballot" :value="$position->sort_order" min="0" max="999" />
            <x-form.checkbox name="allow_abstain" label="Allow abstain" :checked="$position->allow_abstain" hint="Voters may choose not to vote for this position." />
        </div>
        <div class="mt-6 flex gap-3"><x-button>{{ $position->exists ? 'Save' : 'Add position' }}</x-button><x-button :href="route('admin.elections.show', $election)" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
