{{-- Block card for the explorer (DESIGN.md block-card: dark elevated, mono fields). --}}
@props(['block', 'status' => 'valid', 'link' => true])
@php
    $edge = match ($status) { 'tampered' => 'border-l-tampered-dark', 'untrusted' => 'border-l-pending-dark', default => 'border-l-transparent' };
@endphp
<article {{ $attributes->merge(['class' => "rounded-xl border-l-4 {$edge} bg-surface-dark-elevated p-5 text-white sm:p-6"]) }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-baseline gap-3">
            <h3 class="mono text-title-md text-white">Block #{{ $block->block_index }}</h3>
            <span class="text-sm text-on-dark-soft">{{ $block->block_index === 0 ? 'Genesis' : $block->ballot_count.' ballot'.($block->ballot_count === 1 ? '' : 's') }}</span>
        </div>
        <x-block-status :status="$status" :dark="true" />
    </div>
    <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm md:grid-cols-2">
        <div class="flex items-center justify-between gap-3 md:justify-start"><dt class="w-24 shrink-0 text-on-dark-soft">Hash</dt><dd><x-hash :value="$block->hash" :dark="true" /></dd></div>
        <div class="flex items-center justify-between gap-3 md:justify-start"><dt class="w-24 shrink-0 text-on-dark-soft">Previous</dt><dd><x-hash :value="$block->previous_hash" :dark="true" /></dd></div>
        <div class="flex items-center justify-between gap-3 md:justify-start"><dt class="w-24 shrink-0 text-on-dark-soft">Merkle root</dt><dd><x-hash :value="$block->merkle_root" :dark="true" /></dd></div>
        <div class="flex items-center justify-between gap-3 md:justify-start"><dt class="w-24 shrink-0 text-on-dark-soft">Nonce</dt><dd class="mono">{{ number_format($block->nonce) }} <span class="text-on-dark-soft">· difficulty {{ $block->difficulty }}</span></dd></div>
        <div class="flex items-center justify-between gap-3 md:justify-start"><dt class="w-24 shrink-0 text-on-dark-soft">Sealed</dt><dd class="mono">{{ $block->sealedAt()->format('Y-m-d H:i:s.v') }}</dd></div>
    </dl>
    @if ($link)
        <div class="mt-4 border-t border-white/10 pt-4">
            <a href="{{ route('admin.chain.block', $block) }}" class="text-sm font-semibold text-white hover:underline">Inspect block →</a>
        </div>
    @endif
</article>
