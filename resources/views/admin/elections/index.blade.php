<x-layouts.panel title="Elections">
    <x-page-header eyebrow="Administration" title="Elections">
        <x-slot:actions><x-button :href="route('admin.elections.create')">New election</x-button></x-slot:actions>
    </x-page-header>

    <x-bulk-removal :action="route('admin.elections.destroy-selected')"
                    title="Delete selected draft elections?" message="The selected drafts and their ballot setups will be permanently deleted." button="Delete selected drafts" />

    <div class="mt-3 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th scope="col"><span class="sr-only">Select</span></th><th>Election</th><th>Status</th><th>Schedule</th><th class="text-right">Positions</th><th class="text-right">Voters</th><th></th></tr></thead>
            <tbody>
                @forelse ($elections as $election)
                    <tr>
                        <td>
                            @if ($election->isDraft())
                            <input type="checkbox" class="checkbox" name="ids[]" form="bulk-removal" value="{{ $election->id }}"
                                   aria-label="Select {{ $election->title }}" data-selection-label="{{ $election->title }}">
                            @else
                                <span class="text-muted" aria-hidden="true">—</span><span class="sr-only">Only drafts can be deleted</span>
                            @endif
                        </td>
                        <td class="font-semibold">{{ $election->title }}</td>
                        <td><x-election-status :election="$election" /></td>
                        <td class="mono whitespace-nowrap text-body">{{ $election->start_at->format('M j') }} – {{ $election->end_at->format('M j, Y') }}</td>
                        <td class="mono text-right">{{ $election->positions_count }}</td>
                        <td class="mono text-right">{{ $election->election_voters_count }}</td>
                        <td class="text-right"><a href="{{ route('admin.elections.show', $election) }}" class="btn-text">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-muted">No elections yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $elections->links() }}
</x-layouts.panel>
