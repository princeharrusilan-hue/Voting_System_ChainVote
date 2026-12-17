<x-layouts.panel title="Admin dashboard">
    <x-page-header title="Admin dashboard" />
    <div class="staff-desk">
        @forelse ($elections as $election)
            <article class="staff-election">
                <x-election-status :election="$election" />
                <h2>{{ $election->title }}</h2>
                <p class="staff-date"><x-election-schedule :election="$election" /></p>
                <div class="staff-actions">
                    <a href="{{ route('admin.elections.show', $election) }}#ballot">{{ $election->structureLocked() ? 'View ballot' : 'Manage ballot' }}</a>
                    <a href="{{ route('admin.elections.voters.index', $election) }}">Manage voters</a>
                    <a href="{{ route('admin.elections.edit', $election) }}">Election settings</a>
                </div>
                @if ($election->isActive())<p class="staff-note">The candidate list is final. You can still edit names, photos and party-lists.</p>@endif
            </article>
        @empty
            <p>No active or draft elections.</p>
        @endforelse
        <div class="flex flex-wrap items-center gap-5">
            <x-button :href="route('admin.elections.create')" variant="secondary">New election</x-button>
            <a class="quiet-link" href="{{ route('admin.elections.index') }}">All elections</a>
        </div>
    </div>
</x-layouts.panel>
