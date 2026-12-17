<x-layouts.panel title="COMELEC dashboard">
    <x-page-header title="COMELEC dashboard" />
    <div class="staff-desk">
        @forelse ($open->concat($planned) as $election)
            <article class="staff-election">
                <x-election-status :election="$election" />
                <h2>{{ $election->title }}</h2>
                <p class="staff-date"><x-election-schedule :election="$election" /></p>
                @if ($election->isActive())
                    <div class="mt-4"><x-live-results-control :election="$election" /></div>
                @endif
                <div class="staff-profile-links">
                    <div>
                        <a class="quiet-link" href="{{ route('comelec.candidates.index', $election) }}">Edit candidate profiles</a>
                        <p class="text-sm text-muted">{{ $election->candidates_count }} {{ Str::plural('candidate', $election->candidates_count) }}</p>
                    </div>
                    <a class="quiet-link" href="{{ route('comelec.schedule.edit', $election) }}">Schedule</a>
                </div>
            </article>
        @empty
            <p>No active or draft elections.</p>
        @endforelse
        <details class="staff-settings"><summary>Backgrounds and chatbot</summary>
            <p class="mb-2 text-sm text-muted">{{ $chatToday }} chat messages today · {{ $faqCount }} FAQs</p>
            <div class="flex flex-wrap items-center gap-4">
            <a class="quiet-link" href="{{ route('comelec.faqs.index') }}">Chatbot FAQs</a>
            @foreach ($open->concat($planned) as $election)
                <a class="quiet-link" href="{{ route('comelec.theme.election.edit',$election) }}">Backgrounds · {{ $election->title }}</a>
            @endforeach
            <a class="quiet-link w-fit" href="{{ route('comelec.chat-logs.index') }}">Chatbot activity</a></div>
        </details>
    </div>
</x-layouts.panel>
