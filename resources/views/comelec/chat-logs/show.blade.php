<x-layouts.panel title="Conversation">
    <x-page-header eyebrow="Chat logs" title="Conversation" :subtitle="($log->user ? $log->user->role->label() : 'Guest').' · session '.substr($log->session_hash, 0, 10)">
        <x-slot:actions><x-button :href="route('comelec.chat-logs.index')" variant="secondary" size="sm">Back</x-button></x-slot:actions>
    </x-page-header>
    <div class="mt-8 max-w-3xl space-y-4">
        @foreach ($thread as $entry)
            <div class="flex justify-end"><div class="max-w-[85%] rounded-lg bg-primary px-4 py-3 text-sm text-white {{ $entry->is($log) ? 'ring-2 ring-ink ring-offset-2' : '' }}">{{ $entry->message }}</div></div>
            <div class="flex justify-start">
                <div class="max-w-[85%]">
                    <div class="rounded-lg bg-surface-strong px-4 py-3 text-sm whitespace-pre-line text-ink">{{ $entry->response }}</div>
                    <p class="mt-1 text-xs text-muted">{{ $entry->source->label() }} · <span class="mono">{{ $entry->created_at?->format('M j, H:i:s') }}</span></p>
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.panel>
