@php
    $voters = $resource === 'voters';
    $title = $voters ? 'Review voter removal' : 'Review whitelist removal';
    $total = array_sum($counts);
    $changes = $counts['deleted'] + $counts['deactivated'];
@endphp
<x-layouts.panel :title="$title">
    <x-page-header eyebrow="Administration" :title="$title" />
    <section class="card mt-6 max-w-2xl">
        @error('preview')
            <p role="alert" class="mb-4 text-tampered">{{ $message }}</p>
        @enderror
        <h2 class="text-xl font-semibold">{{ number_format($total) }} {{ $voters ? Str::plural('voter', $total) : Str::plural('unclaimed entry', $total) }} across all pages</h2>
        @if ($filters['q'] !== '')
            <p class="mt-1 text-sm text-body">Search applied: <strong>{{ $filters['q'] }}</strong></p>
        @endif

        @if ($voters)
            <dl class="my-5 space-y-2 text-body">
                <div><dt class="inline font-semibold">{{ number_format($counts['deleted']) }} to delete.</dt> <dd class="inline">These students have never cast a ballot.</dd></div>
                <div><dt class="inline font-semibold">{{ number_format($counts['deactivated']) }} to deactivate.</dt> <dd class="inline">These students have voted. Their sign-in will be disabled and their ballots and receipts will be preserved.</dd></div>
                @if ($counts['inactive'])
                    <div><dt class="inline font-semibold">{{ number_format($counts['inactive']) }} already inactive.</dt> <dd class="inline">Their voting history is preserved.</dd></div>
                @endif
            </dl>
        @else
            <p class="my-5 text-body">Removing these entries takes away permission to sign up. Students who have already registered keep their accounts.</p>
        @endif

        <form method="POST" action="{{ route('admin.'.$resource.'.destroy-selected', $filters) }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="preview" value="{{ $token }}">
            @if ($voters && $counts['deleted'])
                <label class="flex items-start gap-2 text-sm font-semibold">
                    <input type="checkbox" name="remove_signup" value="1" class="checkbox">
                    Also remove signup permission for deleted accounts
                </label>
                <p class="mt-1 text-sm text-body">Choose this for graduates. Keeping their whitelist entries allows them to register again.</p>
            @endif
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a class="btn btn-secondary" href="{{ route('admin.'.$resource.'.index', $filters) }}">{{ $changes ? 'Cancel' : 'Back to list' }}</a>
                @if ($changes)
                    <button type="submit" class="btn btn-danger">Confirm removal of {{ number_format($changes) }} {{ $voters ? Str::plural('voter', $changes) : Str::plural('entry', $changes) }}</button>
                @endif
            </div>
        </form>
    </section>
</x-layouts.panel>
