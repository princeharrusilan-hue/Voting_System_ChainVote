@props(['title', 'eyebrow' => null, 'subtitle' => null, 'level' => 1])
<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($eyebrow)<p class="eyebrow mb-2">{{ $eyebrow }}</p>@endif
        @if ((int) $level === 2)
            <h2 class="text-display-sm font-normal">{{ $title }}</h2>
        @else
            <h1 class="text-display-sm font-normal">{{ $title }}</h1>
        @endif
        @if ($subtitle)<p class="mt-2 max-w-2xl text-body">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
