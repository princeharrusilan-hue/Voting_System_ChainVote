<div class="standings-summary">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">{{ $election->isClosed() ? 'Final results' : ($election->resultsReleased() ? 'Live results, not final' : 'Admin preview · hidden from voters') }}</h2>
        <x-chain-badge :integrity="$tally['integrity']" />
    </div>
    @unless ($tally['withheld'])
        <dl class="count-summary">
            <div><dt>Ballots counted</dt><dd>{{ number_format($tally['ballots_counted']) }}</dd></div>
            <div><dt>Voter turnout</dt><dd>{{ $turnout['eligible'] ? round($turnout['voted'] / $turnout['eligible'] * 100, 1) : 0 }}% <small>({{ number_format($turnout['voted']) }} of {{ number_format($turnout['eligible']) }})</small></dd></div>
        </dl>
        @unless ($election->isClosed())<p class="mt-2 text-sm text-muted">This count updates every 15 seconds and includes only sealed ballots.</p>@endunless
        @if ($tally['pending'])<p class="text-sm text-muted">{{ $tally['pending'] }} {{ Str::plural('ballot', $tally['pending']) }} waiting to be sealed.</p>@endif
    @endunless
</div>
@if ($tally['withheld'])
    <div class="card mt-4"><h2 class="font-semibold">Results withheld</h2><p class="mt-2">Chain validation failed at block #{{ $tally['integrity']->firstInvalidIndex }}. {{ $tally['integrity']->reason }}</p></div>
@else
    <p class="tally-note">Percentages use the number of ballots counted for each office.</p>
    <div class="standings-grid">
        @foreach ($tally['positions'] as $position)
            <article class="standings-card" data-office-id="{{ $position['id'] }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xl font-semibold">{{ $position['title'] }}</h2>
                    <span class="text-sm text-muted">{{ $position['seats'] }} {{ Str::plural('seat', $position['seats']) }}</span>
                </div>
                @if ($position['seats'] > 1)
                    <p class="mt-1 text-sm text-muted">Voters {{ $election->isClosed() ? 'could' : 'can' }} choose up to {{ $position['seats'] }} candidates, so the percentages can add up to more than 100%.</p>
                @endif
                @if ($position['tie'])<p class="mt-3 text-sm font-semibold">Tie for the last seat{{ $election->isClosed() ? '. COMELEC resolves the tie.' : ' in the current count.' }}</p>@endif
                @if (! $position['candidates'])
                    <p class="mt-3 text-sm">No candidates are listed for this office.</p>
                @elseif (! $position['total_votes'])
                    <p class="mt-3 text-sm">{{ $election->isClosed() ? 'No candidate votes were counted for this office.' : 'No candidate votes counted yet.' }}</p>
                @endif
                @if ($position['candidates'])
                    <table class="tally-table">
                        <caption class="sr-only">{{ $position['title'] }} standings</caption>
                        <thead><tr><th scope="col">Candidate</th><th scope="col">Votes</th><th scope="col">Share</th></tr></thead>
                        <tbody>
                        @foreach (collect($position['candidates'])->sortByDesc('votes') as $candidate)
                            <tr>
                                <th scope="row">
                                    {{ $candidate['name'] }}
                                    @if ($candidate['tied'])<span class="result-tag">Tied</span>
                                    @elseif ($candidate['elected'])<span class="result-tag">{{ $election->isClosed() ? 'Elected' : 'Leading' }}</span>@endif
                                    @if (filled($candidate['party_list']))<small><x-party-list :name="$candidate['party_list']" /></small>@endif
                                </th>
                                <td>{{ number_format($candidate['votes']) }}</td>
                                <td>{{ number_format($candidate['percent'], 1) }}%<span class="standing-track" aria-hidden="true"><span style="width: {{ $candidate['percent'] }}%"></span></span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
                <p class="mt-4 border-t border-hairline pt-3 text-xs text-muted">{{ $position['ballots'] }} {{ Str::plural('ballot', $position['ballots']) }} · {{ $position['abstain'] }} abstained @if ($position['invalid']) · {{ $position['invalid'] }} invalid @endif</p>
            </article>
        @endforeach
    </div>
@endif
