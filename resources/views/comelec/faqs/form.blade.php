<x-layouts.panel :title="$faq->exists ? 'Edit FAQ' : 'Add FAQ'">
    <x-page-header eyebrow="Chatbot" :title="$faq->exists ? 'Edit FAQ' : 'Add FAQ'" />
    <form method="POST" action="{{ $faq->exists ? route('comelec.faqs.update', $faq) : route('comelec.faqs.store') }}" class="mt-8 max-w-3xl">
        @csrf
        @if ($faq->exists) @method('PUT') @endif
        <div class="card space-y-6">
            <x-form.input name="question" label="Question" :value="$faq->question" required maxlength="255" />
            <x-form.textarea name="answer" label="Answer" :value="$faq->answer" rows="6" required maxlength="3000" hint="Keep it factual and neutral." />
            <x-form.input name="keywords" label="Keywords" :value="$faq->keywords" maxlength="255" hint="Space-separated words that should match this FAQ, including Filipino terms (e.g. vote boto paano)." />
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.select name="election_id" label="Applies to" :options="$elections->pluck('title', 'id')->all()" :value="$faq->election_id" placeholder="All elections" />
                <x-form.input name="sort_order" type="number" label="Order" :value="$faq->sort_order ?? 0" min="0" max="999" />
            </div>
            <x-form.checkbox name="is_published" label="Published" :checked="$faq->is_published" hint="Hidden FAQs are not used by the chatbot." />
        </div>
        <div class="mt-6 flex gap-3"><x-button>Save</x-button><x-button :href="route('comelec.faqs.index')" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
