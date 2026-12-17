@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'rows' => 4])
@php $id = $attributes->get('id', $name); @endphp
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @error($name) aria-invalid="true" @enderror
              {{ $attributes->except('id')->merge(['class' => 'input']) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="help">{{ $hint }}</p>@endif
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
