@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null])
@php $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name)); @endphp
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
           @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
           {{ $attributes->except('id')->merge(['class' => 'input']) }}>
    @if ($hint)<p class="help">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $id }}-error" class="error">{{ $message }}</p>@enderror
</div>
