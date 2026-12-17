<x-layouts.panel title="Chat logs">
    <x-page-header eyebrow="Chatbot" title="Chat logs" subtitle="Questions people asked the chatbot. Messages in which someone revealed their own vote are redacted before storage.">
        <x-slot:actions>
            <form method="POST" action="{{ route('comelec.chat-logs.purge') }}" data-confirm-title="Delete older chat logs?" data-confirm-message="Chat logs older than {{ $retention }} days will be permanently deleted." data-confirm-action="Delete older logs" data-destructive>
                @csrf @method('DELETE')<x-button data-confirm-trigger disabled variant="secondary" size="sm">Apply {{ $retention }}-day retention now</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mt-8 flex flex-wrap items-end gap-3">
        <div class="w-72"><x-form.input name="q" label="Search" :value="$search" placeholder="Words in question or answer" /></div>
        <div class="w-48"><x-form.select name="source" label="Answered by" :options="['claude' => 'Claude API', 'faq' => 'FAQ match', 'fallback' => 'Fallback', 'refused' => 'Guardrail refusal']" :value="$source" placeholder="Any" /></div>
        <x-button variant="secondary">Filter</x-button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th>When</th><th>From</th><th>Question</th><th>Answered by</th><th></th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="mono whitespace-nowrap text-body">{{ $log->created_at?->format('M j, H:i') }}</td>
                        <td class="whitespace-nowrap">{{ $log->user ? $log->user->role->label() : 'Guest' }}</td>
                        <td class="max-w-md truncate">{{ $log->message }}</td>
                        <td><x-badge :tone="$log->source->value === 'refused' ? 'pending' : 'neutral'">{{ $log->source->label() }}</x-badge></td>
                        <td class="text-right"><a href="{{ route('comelec.chat-logs.show', $log) }}" class="btn-text text-sm">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-muted">No chat logs.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layouts.panel>
