<x-layouts.panel title="Candidate profiles">
    <x-page-header :eyebrow="$election->title" title="Candidate profiles" subtitle="Open a profile to edit its platform, stances or background." />
    @foreach ($election->positions as $position)
        <section class="roster">
            <div class="roster-heading"><h2>{{ $position->title }}</h2>
                @if (auth()->user()->isAdmin() && $election->isDraft())
                    <a class="btn btn-primary" href="{{ route('admin.positions.candidates.create', $position) }}">Add profile</a>
                @endif
            </div>
            <div class="staff-candidates">
                @forelse ($position->candidates as $candidate)
                    <a class="staff-candidate" href="{{ route('comelec.candidates.show', $candidate) }}">
                        <x-avatar :candidate="$candidate" :size="44" />
                        <span class="min-w-0"><strong>{{ $candidate->name }}</strong>
                            <small><x-party-list :name="$candidate->party_list" /> · {{ $candidate->platforms_count }} {{ Str::plural('platform', $candidate->platforms_count) }} · {{ $candidate->stanceMedia?->hasContent() ? 'Stances added' : 'No stances yet' }}</small>
                        </span>
                        <x-ui-icon name="chevron" :size="16" />
                    </a>
                @empty<p class="text-muted">No profiles yet.</p>@endforelse
            </div>
        </section>
    @endforeach
    @if ($election->positions->isEmpty())<p class="mt-4 text-muted">Add a position before creating profiles.</p>@endif
</x-layouts.panel>
