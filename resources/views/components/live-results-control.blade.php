@props(['election'])
<div class="publish-row">
    <div>
        <h3 class="font-semibold text-ink">Live results</h3>
        <p class="visibility-state"><span class="visibility-dot {{ $election->live_results ? 'is-visible' : '' }}" aria-hidden="true"></span>{{ $election->live_results ? 'Visible to voters' : 'Hidden from voters' }}</p>
    </div>
    <form method="POST" action="{{ route('comelec.elections.live-results', $election) }}">
        @csrf @method('PATCH')
        <input type="hidden" name="published" value="{{ $election->live_results ? 0 : 1 }}">
        <x-button size="sm" :variant="$election->live_results ? 'secondary' : 'primary'">{{ $election->live_results ? 'Hide live results' : 'Show live results' }}</x-button>
    </form>
    @if ($election->live_results)
        <a class="quiet-link published-link" href="{{ route('results.show', $election) }}">View public results</a>
    @endif
</div>
