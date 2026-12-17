@props(['name', 'size' => 'lg', 'label' => null])
@php $width = ['md' => 'sm:max-w-lg', 'lg' => 'sm:max-w-2xl', 'xl' => 'sm:max-w-5xl', 'full' => 'sm:max-w-6xl'][$size] ?? 'sm:max-w-2xl'; @endphp
<dialog id="{{ $name }}" aria-label="{{ $label }}" x-data="{ trigger: null }"
        @open-modal.window="if ($event.detail === @js($name) && !$el.open) { trigger = $event.target; $el.showModal(); $el.scrollTop = 0; $el.querySelector('[data-dialog-scroll]')?.scrollTo(0, 0) }"
        @close-modal.window="if ($event.detail === @js($name) && $el.open) $el.close()"
        @click.self="$el.close()"
        @close="trigger?.focus({ preventScroll: true })"
        {{ $attributes->class("cv-dialog {$width}") }}>
    <div>{{ $slot }}</div>
</dialog>
