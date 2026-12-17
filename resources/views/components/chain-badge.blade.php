{{-- Chain integrity indicator: VALID / TAMPERED AT BLOCK #n --}}
@props(['integrity', 'dark' => false])
@if ($integrity->valid)
    <span {{ $attributes->merge(['class' => $dark ? 'badge bg-white/10 text-white' : 'badge']) }}>
        <span class="dot {{ $dark ? 'bg-valid-dark' : 'bg-valid' }}" aria-hidden="true"></span>
        Chain valid
    </span>
@else
    <span {{ $attributes->merge(['class' => $dark ? 'badge bg-white/10 text-white' : 'badge']) }}>
        <span class="dot {{ $dark ? 'bg-tampered-dark' : 'bg-tampered' }}" aria-hidden="true"></span>
        {{ $integrity->firstInvalidIndex !== null ? 'Tampered at block #'.$integrity->firstInvalidIndex : 'Chain invalid' }}
    </span>
@endif
