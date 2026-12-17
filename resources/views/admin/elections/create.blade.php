<x-layouts.panel title="New election">
    <x-page-header eyebrow="Elections" title="New election" subtitle="Elections start as drafts. Add positions and candidates, then activate." />
    <form method="POST" action="{{ route('admin.elections.store') }}" class="mt-8 max-w-3xl">
        @csrf
        @include('admin.elections._form')
        <div class="mt-6 flex gap-3"><x-button>Create election</x-button><x-button :href="route('admin.elections.index')" variant="secondary">Cancel</x-button></div>
    </form>
</x-layouts.panel>
