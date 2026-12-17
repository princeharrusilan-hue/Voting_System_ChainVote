@props(['at'])
@php $local = $at->toImmutable()->setTimezone('Asia/Manila'); @endphp
<time datetime="{{ $local->toIso8601String() }}">{{ $local->format('M j, Y') }} at {{ $local->format('g:i A') }} PHT</time>
