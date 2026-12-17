@props(['action', 'title', 'message', 'button' => 'Remove selected', 'signup' => false, 'allUrl' => null, 'allLabel' => null])
<form id="bulk-removal" action="{{ $action }}" method="POST" class="bulk-removal"
      data-confirm-title="{{ $title }}" data-confirm-message="{{ $message }}" data-confirm-action="{{ $button }}" data-destructive>
    @csrf
    @method('DELETE')
    <div class="bulk-controls">
        <label><input class="checkbox" type="checkbox" data-select-page disabled> Select eligible on this page</label>
        <span class="text-sm text-muted" data-selection-count aria-live="polite">0 selected</span>
        <button type="submit" class="btn btn-danger btn-sm" data-confirm-trigger disabled>{{ $button }}</button>
        @if ($allUrl)
            <a class="btn btn-secondary btn-sm" href="{{ $allUrl }}">{{ $allLabel }}</a>
        @endif
    </div>
    @if ($signup)
        <label class="bulk-signup" hidden>
            <input class="checkbox" type="checkbox" name="remove_signup" value="1">
            Also remove whitelist entries for accounts that are deleted
        </label>
    @endif
    @if ($errors->has('preview') || $errors->has('ids') || $errors->has('ids.*') || $errors->has('remove_signup'))
        <p role="alert" class="text-sm text-tampered">{{ $errors->first() }}</p>
    @endif
</form>
