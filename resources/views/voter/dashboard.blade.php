<x-layouts.app title="My elections">
    <section class="election-register" aria-labelledby="my-elections-title">
        <h1 id="my-elections-title" class="register-title">My elections</h1>
        <div class="register-list">
            @forelse ($entries as $entry)
                @php $election = $entry->election; @endphp
                <article class="register-entry">
                    <div>
                        @if ($entry->has_voted)
                            <p class="register-status">You voted</p>
                        @elseif (! $entry->is_verified)
                            <p class="register-status">Awaiting voter verification</p>
                        @elseif (! $election->isClosed())
                            <x-election-status :election="$election" />
                        @endif
                        <h2 class="register-name">{{ $election->title }}</h2>
                        <p class="register-date"><x-election-schedule :election="$election" /></p>
                        @if (! $entry->has_voted && ! $entry->is_verified)
                            <p class="mt-2 text-sm text-body">Contact COMELEC to check your voter registration.</p>
                        @endif
                    </div>
                    @if ($entry->has_voted || ($entry->is_verified && $election->isOpen()) || $election->resultsReleased())
                        <div class="register-actions">
                            @if ($entry->has_voted)
                                <a class="quiet-link" href="{{ route('verify.show') }}">Verify receipt</a>
                            @elseif ($entry->is_verified && $election->isOpen())
                                <x-button :href="route('ballot.create', $election)">Vote</x-button>
                            @endif
                            @if ($election->resultsReleased())
                                <a class="quiet-link" href="{{ route('results.show', $election) }}">{{ $election->isClosed() ? 'View results' : 'View live results' }}</a>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="register-empty">
                    <p>You are not registered for an election yet.</p>
                    <p>Contact COMELEC to check your voter registration.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.app>
