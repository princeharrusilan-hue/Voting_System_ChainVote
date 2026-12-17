@props(['name', 'label', 'checked' => false, 'hint' => null])
<div>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="inline-flex cursor-pointer items-start gap-3">
        <input type="checkbox" name="{{ $name }}" value="1" class="checkbox mt-0.5" @checked(old($name, $checked)) {{ $attributes }}>
        <span>
            <span class="block text-sm font-semibold text-ink">{{ $label }}</span>
            @if ($hint)<span class="block text-sm text-muted">{{ $hint }}</span>@endif
        </span>
    </label>
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
