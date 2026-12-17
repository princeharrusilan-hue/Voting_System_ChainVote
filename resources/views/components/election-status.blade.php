@props(['election'])
@php
    $open = $election->isOpen();
    $label = match (true) {
        $election->isDraft() => 'Draft',
        $election->isClosed() => 'Closed',
        $open => 'Voting open',
        $election->hasNotStarted() => 'Upcoming',
        default => 'Ended',
    };
@endphp
<x-badge :tone="$open ? 'primary' : ($election->isClosed() ? 'dark' : 'neutral')" {{ $attributes }}>{{ $label }}</x-badge>
