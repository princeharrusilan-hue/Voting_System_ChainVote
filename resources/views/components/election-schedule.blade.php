@props(['election'])
@php
    [$label, $at] = match (true) {
        $election->isDraft() => ['Scheduled start', $election->start_at],
        $election->isClosed(), $election->isPastEnd() => ['Voting closed', $election->end_at],
        $election->hasNotStarted() => ['Voting opens', $election->start_at],
        default => ['Voting closes', $election->end_at],
    };
@endphp
{{ $label }} <strong class="schedule-at"><x-election-time :at="$at" /></strong>
