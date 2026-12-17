{{-- Stat tile. tone: null (white card) or a Figma color block: sky | ice | aqua | periwinkle | mist | frost --}}
@props(['label', 'value', 'hint' => null, 'tone' => null])
<div {{ $attributes->merge(['class' => $tone ? "block-tile block-{$tone} p-5" : 'rounded-xl border border-hairline bg-canvas p-5']) }}>
    <p class="eyebrow">{{ $label }}</p>
    <p class="mono mt-2 text-[28px] leading-none text-ink">{{ $value }}</p>
    @if ($hint)<p class="mt-2 text-sm text-muted">{{ $hint }}</p>@endif
</div>
