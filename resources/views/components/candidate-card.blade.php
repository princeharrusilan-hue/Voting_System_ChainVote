@props(['candidate', 'position', 'checked' => false, 'voting' => true])
@php
    $multi = $position->isMultiSeat();
    $number = str_pad((string) $candidate->ballot_number, 2, '0', STR_PAD_LEFT);
    $details = array_filter([$voting ? 'No. '.$number : null, $candidate->course], 'filled');
@endphp
<article class="{{ $voting ? 'ballot-entry' : 'directory-entry' }}">
    @if ($voting)
        <label class="entry-choice">
            <input type="{{ $multi ? 'checkbox' : 'radio' }}" class="sr-only" name="selections[{{ $position->id }}]{{ $multi ? '[]' : '' }}"
                   value="{{ $candidate->id }}" aria-label="Select {{ $candidate->name }}" aria-describedby="candidate-meta-{{ $candidate->id }}" @checked($checked)
                   :checked="has({{ $position->id }}, '{{ $candidate->id }}')" @change="change({{ $position->id }}, $el)"
                   @if ($multi) :disabled="!has({{ $position->id }}, '{{ $candidate->id }}') && selectedCount({{ $position->id }}) >= {{ $position->seats }}" @endif>
            <span class="pick-symbol" aria-hidden="true"></span>
    @else
        <div class="entry-identity">
            <span class="directory-number"><span class="sr-only">Ballot number </span>{{ $number }}</span>
    @endif
            <x-avatar :candidate="$candidate" :size="44" />
            <span class="entry-text">
                <span class="entry-name">{{ $candidate->name }}</span>
                @if ($details || filled($candidate->party_list))
                    <span class="entry-meta" @if ($voting) id="candidate-meta-{{ $candidate->id }}" @endif>
                        {{ implode(' · ', $details) }}
                        @if (filled($candidate->party_list))
                            <span class="block sm:inline">
                                @if ($details)<span class="hidden sm:inline" aria-hidden="true"> · </span>@endif
                                <x-party-list :name="$candidate->party_list" />
                            </span>
                        @endif
                    </span>
                @endif
            </span>
    @if ($voting)
        </label>
    @else
        </div>
    @endif
    <button type="button" class="entry-profile" aria-haspopup="dialog" aria-label="View candidate profile for {{ $candidate->name }}"
            @click="$dispatch('open-modal', 'platform-{{ $candidate->id }}')">Profile</button>
</article>
