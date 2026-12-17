<x-layouts.panel :title="$election->title">
    <x-page-header :eyebrow="'Election #'.$election->id" :title="$election->title" :subtitle="$election->description">
        <x-slot:actions>
            @can('update', $election)<x-button :href="route('admin.elections.edit', $election)" variant="secondary" size="sm">Election settings</x-button>@endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 flex flex-wrap items-center gap-2">
        <x-election-status :election="$election" />
        <span class="text-sm text-muted"><span class="font-medium text-ink">{{ $election->start_at->format('M j, Y g:i A') }}</span> to <span class="font-medium text-ink">{{ $election->end_at->format('M j, Y g:i A') }}</span></span>
    </div>

    @if ($election->isActive())
        <div class="mt-5"><x-live-results-control :election="$election" /></div>
    @endif
    <details class="staff-settings mt-4"><summary>Election statistics</summary>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat label="Verified voters" :value="$eligible" tone="sky" />
        <x-stat label="Voted" :value="$voted" tone="aqua" />
        <x-stat label="Blocks" :value="$blocks" tone="periwinkle" />
        <x-stat label="Pending ballots" :value="$pending" tone="frost" />
    </div>

    </details>

    <div class="mt-4 flex flex-wrap gap-2">
        <x-button :href="route('admin.elections.voters.index', $election)" variant="secondary" size="sm">Voter list</x-button>
        <x-button :href="route('admin.chain.index', $election)" variant="secondary" size="sm">Blockchain explorer</x-button>
        <x-button :href="route('comelec.candidates.index', $election)" variant="secondary" size="sm">Platforms & stance content</x-button>
        @if ($election->isClosed() || ($election->isActive() && ! $election->live_results))
            <x-button :href="route('results.show', $election)" variant="secondary" size="sm">{{ $election->resultsReleased() ? 'Results' : 'Preview results' }}</x-button>
        @endif
        @can('delete', $election)
            <form method="POST" action="{{ route('admin.elections.destroy', $election) }}" data-confirm-title="Delete draft election?" data-confirm-message="“{{ $election->title }}” and its ballot setup will be permanently deleted." data-confirm-action="Delete draft" data-destructive>
                @csrf @method('DELETE')<x-button data-confirm-trigger disabled variant="danger" size="sm">Delete draft</x-button>
            </form>
        @endcan
    </div>

    <div class="mt-7 flex flex-wrap items-center justify-between gap-3">
        <h2 id="ballot" class="text-title-md font-semibold">Ballot</h2>
        @can('modifyStructure', $election)
            <x-button :href="route('admin.elections.positions.create', $election)" size="sm">Add position</x-button>
        @else
            <span class="text-sm text-muted">Ballot locked</span>
        @endcan
    </div>

    <div class="mt-4 space-y-4">
        @forelse ($election->positions as $position)
            <section class="card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-title-md font-semibold">{{ $position->title }}</h3>
                        <p class="text-sm text-muted">Order {{ $position->sort_order }} · {{ $position->seats > 1 ? $position->seats.' winners, choose up to '.$position->seats : '1 winner' }} · {{ $position->allow_abstain ? 'Abstain allowed' : 'No abstain' }}</p>
                    </div>
                    @can('modifyStructure', $election)
                        <div class="flex gap-2">
                            <x-button :href="route('admin.positions.candidates.create', $position)" size="sm">Add profile</x-button>
                            <x-button :href="route('admin.positions.edit', $position)" variant="secondary" size="sm">Edit</x-button>
                            <form method="POST" action="{{ route('admin.positions.destroy', $position) }}" data-confirm-title="Delete position?" data-confirm-message="“{{ $position->title }}” and its candidates will be permanently deleted." data-confirm-action="Delete position" data-destructive>
                                @csrf @method('DELETE')<x-button data-confirm-trigger disabled variant="danger" size="sm">Delete</x-button>
                            </form>
                        </div>
                    @endcan
                </div>
                <div class="mt-4 divide-y divide-hairline-soft">
                    @forelse ($position->candidates as $candidate)
                        <div class="flex flex-wrap items-center gap-4 py-3">
                            <x-avatar :candidate="$candidate" :size="40" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-ink"><span class="mono mr-2 text-muted">{{ $candidate->ballot_number }}</span>{{ $candidate->name }}</p>
                                <p class="text-sm text-muted"><x-party-list :name="$candidate->party_list" />@if ($candidate->course || $candidate->year_level) · {{ trim($candidate->course.' '.$candidate->year_level) }}@endif</p>
                            </div>
                            @can('update', $election)
                                <a href="{{ route('admin.candidates.edit', $candidate) }}" class="btn-text text-sm">Edit</a>
                            @endcan
                            @can('modifyStructure', $election)
                                <form method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}" data-confirm-title="Remove candidate?" data-confirm-message="{{ $candidate->name }} will be removed from this ballot." data-confirm-action="Remove candidate" data-destructive>
                                    @csrf @method('DELETE')<button data-confirm-trigger disabled class="text-sm font-semibold text-tampered hover:underline">Remove</button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <p class="py-3 text-sm text-muted">No candidates yet.</p>
                    @endforelse
                </div>
            </section>
        @empty
            <x-empty title="No positions yet." text="Add a Senator position and enter the number of seats." />
        @endforelse
    </div>
</x-layouts.panel>
