<x-layouts.app :title="'Ballot · '.$election->title" :compact="true" :chat-raised="true">
    @php
        $choices = [];
        $officeErrors = [];
        foreach ($election->positions as $office) {
            $allowed = $office->candidates->pluck('id')->map(fn ($id) => (string) $id)->all();
            if ($office->allow_abstain) $allowed[] = 'abstain';
            $values = array_filter((array) ($draft[$office->id] ?? []), 'is_scalar');
            $choices[$office->id] = array_values(array_intersect($allowed, $values));
            $error = $errors->first('selections.'.$office->id) ?: $errors->first('selections.'.$office->id.'.*');
            if ($error) $officeErrors[$office->id] = $error;
        }
        $officeIds = $election->positions->modelKeys();
        $total = count($officeIds);
    @endphp
    <div class="voting-page mobile-ballot" x-data="voterBallot(@js((object) $choices), @js($officeIds), @js((object) $officeErrors))">
        <header class="vote-header mesh-soft"><div class="cv-container">
            <x-voting-steps :current="1" />
            <h1 class="vote-title">Your ballot</h1>
            <p class="vote-context">{{ $election->title }}</p>
        </div></header>
        <form id="ballot-form" action="{{ route('ballot.review', $election) }}" method="POST" class="cv-container office-form">
            @csrf
            <input type="hidden" name="ballot_election" value="{{ $election->id }}">
            @error('selections')<p role="alert" class="office-error">{{ $message }}</p>@enderror
            @if ($total)
                <div class="office-tools">
                    <p class="office-overline">Office <span x-text="index + 1">1</span> of {{ $total }}</p>
                    @if ($total > 1)
                        <label class="office-switch"><span class="sr-only">Jump to office</span>
                            <select aria-label="Jump to office" :value="index" @change="move(Number($event.target.value))">
                                @foreach ($election->positions as $item)
                                    <option value="{{ $loop->index }}" x-text="@js($item->title) + (choices[{{ $item->id }}].length ? ' · Answered' : ' · Unanswered')">{{ $item->title }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </div>
            @endif
            @foreach ($election->positions as $position)
                @php $id = $position->id; $multi = $position->isMultiSeat(); @endphp
                <fieldset class="office-page" x-show="office === {{ $id }}" @if (!$loop->first) x-cloak @endif aria-describedby="rule-{{ $id }} error-{{ $id }}">
                    <legend id="office-{{ $id }}" class="office-name" tabindex="-1">{{ $position->title }}</legend>
                    <p class="office-instruction" id="rule-{{ $id }}">{{ $multi ? 'Choose up to '.$position->seats.' '.(Str::lower($position->title) === 'senator' ? 'senators' : 'candidates') : 'Choose one candidate' }} · <strong aria-live="polite" x-text="has({{ $id }}, 'abstain') ? 'Abstained' : selectedCount({{ $id }}) + ' selected'">{{ count(array_diff($choices[$id], ['abstain'])) }} selected</strong>
                        @if ($multi)<small x-text="selectedCount({{ $id }}) >= {{ $position->seats }} ? 'Clear a choice to select someone else.' : 'You may choose fewer than {{ $position->seats }}.'">You may choose fewer than {{ $position->seats }}.</small>@endif
                    </p>
                    <p id="error-{{ $id }}" class="office-error" role="alert" tabindex="-1" x-show="errors[{{ $id }}] || attempted === {{ $id }}" x-cloak
                        x-text="errors[{{ $id }}] || @js($position->missingChoiceMessage())"></p>
                    <div class="ballot-roster">
                        @forelse ($position->candidates as $candidate)
                            <x-candidate-card :candidate="$candidate" :position="$position" :checked="in_array((string) $candidate->id, $choices[$id], true)" />
                        @empty
                            <p class="p-4 text-sm">No candidates are listed for this office.</p>
                        @endforelse
                    </div>
                    @if ($position->allow_abstain)
                        <label class="abstain-choice">
                            <input type="{{ $multi ? 'checkbox' : 'radio' }}" name="selections[{{ $id }}]{{ $multi ? '[]' : '' }}" value="abstain" class="sr-only"
                                   @checked(in_array('abstain', $choices[$id], true)) :checked="has({{ $id }}, 'abstain')" @change="change({{ $id }}, $el)">
                            <span class="choice-mark"><x-ui-icon name="check" :size="14" /></span>
                            <span><strong>Abstain</strong><small>No candidate will receive your vote for this office.@if ($multi) This clears your choices for {{ $position->title }}.@endif</small></span>
                        </label>
                    @endif
                </fieldset>
            @endforeach
            @if (!$total)<p>No offices have been added to this election.</p>@endif
        </form>
        @if ($total)
            <div class="ballot-bar"><div class="cv-container mobile-actions">
                <div class="selection-status" aria-live="polite" aria-atomic="true"><strong><span x-text="answered">0</span> of {{ $total }} offices answered</strong></div>
                <button class="step-back" type="button" x-show="index > 0" x-cloak @click="move(index - 1)">Back</button>
                <button class="btn btn-primary" type="button" x-show="answered < officeIds.length" @click="advance()">Next <x-ui-icon name="arrow" :size="16" /></button>
                <button class="btn btn-primary" type="submit" form="ballot-form" x-show="answered === officeIds.length" x-cloak>Review ballot</button>
            </div></div>
        @endif
        @foreach ($election->positions as $position)
            @foreach ($position->candidates as $candidate)<x-platform-modal :candidate="$candidate" />@endforeach
        @endforeach
    </div>
</x-layouts.app>
