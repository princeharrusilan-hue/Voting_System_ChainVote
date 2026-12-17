@props(['candidate', 'size' => 64])
<span aria-hidden="true" {{ $attributes->class('candidate-avatar') }} style="--portrait-size: {{ $size }}px">
    {{ $candidate->initials() }}
    @if ($url = $candidate->photoUrl())
        <img src="{{ $url }}" alt="" width="{{ $size }}" height="{{ $size }}"
             x-data x-on:error="$el.hidden = true" x-init="if ($el.complete && !$el.naturalWidth) $el.hidden = true">
    @endif
</span>
