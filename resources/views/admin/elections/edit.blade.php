<x-layouts.panel title="Election settings">
    <x-page-header :eyebrow="$election->title" title="Election settings" />
    <form method="POST" action="{{ route('admin.elections.update', $election) }}" class="mt-8 max-w-3xl">
        @csrf
        @method('PUT')
        @include('admin.elections._form')
        <div class="mt-6 flex gap-3"><x-button>Save changes</x-button><x-button :href="route('admin.elections.show', $election)" variant="secondary">Cancel</x-button></div>
    </form>
<section class="card mt-6 max-w-3xl"><h2 class="mb-2 font-semibold">Voting status</h2>
<p class="mb-3 text-sm text-muted">{{ $election->isDraft() ? 'Activation locks positions and candidates.' : 'Closing ends voting and seals remaining ballots.' }}</p>
            @if ($election->isDraft())
                <form method="POST" action="{{ route('admin.elections.status', $election) }}" data-confirm-title="Activate election?" data-confirm-message="Activating “{{ $election->title }}” locks its positions and candidate list." data-confirm-action="Activate election">
                    @csrf @method('PATCH')<input type="hidden" name="status" value="active">
                    <x-button data-confirm-trigger disabled size="sm">Activate election</x-button>
                </form>
            @elseif ($election->isActive())

                <form method="POST" action="{{ route('admin.elections.status', $election) }}" data-confirm-title="Close election?" data-confirm-message="Voting in “{{ $election->title }}” will stop immediately and all remaining ballots will be sealed." data-confirm-action="Close election" data-destructive>
                    @csrf @method('PATCH')<input type="hidden" name="status" value="closed">
                    <x-button data-confirm-trigger disabled variant="danger" size="sm">Close election</x-button>
                </form>
            @endif
</section>
</x-layouts.panel>
