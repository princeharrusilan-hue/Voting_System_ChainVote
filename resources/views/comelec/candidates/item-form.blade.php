<x-layouts.panel :title="'Edit '.$kind">
    <x-page-header :eyebrow="$candidate->name" :title="'Edit '.$kind" />
    <form method="POST" action="{{ $kind === 'experience' ? route('comelec.experiences.update', $item) : route('comelec.platforms.update', $item) }}" class="mt-8 max-w-2xl">
        @csrf
        @method('PUT')
        <div class="card space-y-6">
            <x-form.input name="title" :label="$kind === 'experience' ? 'Role / title' : 'Advocacy'" :value="$item->title" required maxlength="150" />
            @if ($kind === 'experience')
                <div class="grid gap-6 sm:grid-cols-2">
                    <x-form.input name="organization" label="Organization" :value="$item->organization" maxlength="150" />
                    <x-form.input name="year" label="Year" :value="$item->year" maxlength="20" />
                </div>
            @else
                <x-form.textarea name="description" label="Short description" :value="$item->description" rows="4" maxlength="1000" />
            @endif
            <x-form.input name="sort_order" type="number" label="Order" :value="$item->sort_order" min="0" max="999" />
        </div>
        <div class="mt-6 flex gap-3"><x-button>Save</x-button><x-button :href="route('comelec.candidates.show', $candidate)" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
