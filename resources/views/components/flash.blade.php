@php
    $messages = array_filter([
        'status' => session('status'),
        'error' => session('error') ?? ($errors->has('status') ? $errors->first('status') : null),
    ]);
@endphp
@if ($messages)
    <div {{ $attributes->merge(['class' => 'space-y-3']) }}>
        @foreach ($messages as $type => $message)
            <div role="{{ $type === 'error' ? 'alert' : 'status' }}"
                 class="flex items-start gap-3 rounded-md border px-4 py-3 text-sm {{ $type === 'error' ? 'border-tampered/40 bg-canvas text-ink' : 'border-hairline bg-surface-soft text-ink' }}">
                <span class="dot mt-1.5 {{ $type === 'error' ? 'bg-tampered' : 'bg-valid' }}" aria-hidden="true"></span>
                <span>{{ $message }}</span>
            </div>
        @endforeach
    </div>
@endif
