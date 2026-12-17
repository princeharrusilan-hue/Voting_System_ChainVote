<x-layouts.panel title="Chatbot FAQs">
    <x-page-header eyebrow="Chatbot" title="FAQs" subtitle="Official answers. The Claude chatbot reads these, and the rule-based fallback matches questions against them using the keywords.">
        <x-slot:actions><x-button :href="route('comelec.faqs.create')">Add FAQ</x-button></x-slot:actions>
    </x-page-header>
    <div class="mt-8 space-y-3">
        @forelse ($faqs as $faq)
            <article class="card flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        @unless ($faq->is_published)<x-badge>Hidden</x-badge>@endunless
                        <x-badge>{{ $faq->election?->title ?? 'All elections' }}</x-badge>
                    </div>
                    <h2 class="mt-3 font-semibold text-ink">{{ $faq->question }}</h2>
                    <p class="mt-1 text-sm whitespace-pre-line text-body">{{ \Illuminate\Support\Str::limit($faq->answer, 220) }}</p>
                    @if ($faq->keywords)<p class="mt-2 font-mono text-[12px] text-muted">{{ $faq->keywords }}</p>@endif
                </div>
                <div class="flex shrink-0 gap-3">
                    <a href="{{ route('comelec.faqs.edit', $faq) }}" class="btn-text text-sm">Edit</a>
                    <form method="POST" action="{{ route('comelec.faqs.destroy', $faq) }}" data-confirm-title="Delete FAQ?" data-confirm-message="The question “{{ $faq->question }}” and its answer will be removed." data-confirm-action="Delete FAQ" data-destructive>@csrf @method('DELETE')<button data-confirm-trigger disabled class="text-sm font-semibold text-tampered hover:underline">Delete</button></form>
                </div>
            </article>
        @empty
            <x-empty title="No FAQs yet." />
        @endforelse
    </div>
    {{ $faqs->links() }}
</x-layouts.panel>
