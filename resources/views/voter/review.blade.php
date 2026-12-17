<x-layouts.app title="Review your ballot" :compact="true">
    <div class="voting-page review-page">
        <header class="vote-header mesh-soft"><div class="cv-container">
            <x-voting-steps :current="2" />
            <h1 class="vote-title">Review your ballot</h1>
            <p class="review-instruction">You can still change your choices.</p>
        </div></header>
        <div class="cv-container review-wrap">
            <section class="review-sheet" aria-labelledby="review-election">
                <header class="sheet-heading">
                    <h2 id="review-election">{{ $election->title }}</h2>
                    <span>{{ $election->positions->count() }} {{ Str::plural('office', $election->positions->count()) }}</span>
                </header>
                @foreach ($election->positions as $position)
                    @php $chosen = $position->candidates->whereIn('id', $selections[$position->id]); @endphp
                    <section class="sheet-office">
                        <div class="sheet-position">
                            <h3>{{ $position->title }}</h3>
                            @if ($position->isMultiSeat())<p>{{ $chosen->count() }} of {{ $position->seats }} selected</p>@endif
                        </div>
                        <ul class="sheet-choices">
                            @forelse ($chosen as $candidate)
                                <li>
                                    <x-avatar :candidate="$candidate" :size="32" />
                                    <span>
                                        <strong>{{ $candidate->name }}</strong>
                                        <small>
                                            No. {{ str_pad((string) $candidate->ballot_number, 2, '0', STR_PAD_LEFT) }}
                                            @if (filled($candidate->course)) · {{ $candidate->course }} @endif
                                            @if (filled($candidate->party_list)) · <x-party-list :name="$candidate->party_list" /> @endif
                                        </small>
                                    </span>
                                </li>
                            @empty
                                <li class="sheet-abstained">Abstained</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('ballot.create', ['election' => $election, 'review' => $reviewId]) }}#office-{{ $position->id }}" class="edit-link" aria-label="Edit {{ $position->title }}">Edit</a>
                    </section>
                @endforeach
                <form class="sheet-submit" method="POST" action="{{ route('ballot.store', $election) }}" x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <input type="hidden" name="review_id" value="{{ $reviewId }}">
                    <p id="cast-finality" class="text-sm text-body">Your vote becomes final when you select <strong>Confirm and cast</strong>.</p>
                    <button class="btn btn-primary" aria-describedby="cast-finality" :disabled="sending" x-text="sending ? 'Casting…' : 'Confirm and cast'">Confirm and cast</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
