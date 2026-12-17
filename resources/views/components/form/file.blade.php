@props(['name', 'label' => null, 'hint' => null, 'accept' => 'image/jpeg,image/png,image/webp'])
@php $id = $attributes->get('id', $name); @endphp
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <input id="{{ $id }}" type="file" name="{{ $name }}" accept="{{ $accept }}" {{ $attributes->except('id')->merge(['class' => 'input-file']) }}>
    @if ($hint)<p class="help">{{ $hint }}</p>@endif
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
