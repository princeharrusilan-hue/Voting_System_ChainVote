<x-layouts.app title="Results">
    <section class="election-register" aria-labelledby="results-title">
        <h1 id="results-title" class="register-title">Election results</h1>
        <div class="register-list">
            @forelse ($elections as $election)
                <a href="{{ route('results.show', $election) }}" class="register-entry register-result">
                    <span>
                        <span class="register-status">{{ $election->isClosed() ? 'Final results' : 'Live results' }}</span>
                        <span class="register-name">{{ $election->title }}</span>
                        <span class="register-date"><x-election-schedule :election="$election" /></span>
                    </span>
                    <x-ui-icon name="arrow" :size="18" />
                </a>
            @empty
                <div class="register-empty">
                    <p>No results have been published.</p>
                    <p>Check back when voting closes or COMELEC shares a live count.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.app>
