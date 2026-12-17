@props(['title', 'text' => null])
<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-hairline bg-surface-soft px-6 py-12 text-center']) }}>
    <p class="font-semibold text-ink">{{ $title }}</p>
    @if ($text)<p class="mx-auto mt-1 max-w-md text-sm text-muted">{{ $text }}</p>@endif
    @if (! $slot->isEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
