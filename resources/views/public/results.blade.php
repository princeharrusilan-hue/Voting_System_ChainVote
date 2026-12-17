<x-layouts.app :title="'Results · '.$election->title">
    <div class="standings-shell">
        <a class="quiet-link" href="{{ route('results.index') }}">← All results</a>
        <h1 class="standings-title">{{ $election->title }}</h1>
        @if (count($tally['positions']) > 1)
            <div data-office-filter hidden class="standings-filter">
                <label for="results-office">Office</label>
                <select id="results-office">
                    <option value="">All offices</option>
                    @foreach ($tally['positions'] as $position)<option value="{{ $position['id'] }}">{{ $position['title'] }}</option>@endforeach
                </select>
            </div>
        @endif
        <p role="status" data-refresh-status class="mb-3 text-sm text-muted"></p>
        <div data-results-board @unless ($election->isClosed()) data-refresh-url="{{ route('results.show', ['election' => $election, 'board' => 1]) }}" @endunless>
            @include('public.results-board')
        </div>
    </div>
</x-layouts.app>
