<x-layouts.panel title="Voters">
    <x-page-header eyebrow="Administration" title="Voters" subtitle="Voter accounts. Eligibility for a specific election is managed from that election's voter list.">
        <x-slot:actions>
            <x-button :href="route('admin.voters.import')" variant="secondary">Import CSV</x-button>
            <x-button :href="route('admin.voters.create')">Add voter</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('temporary_password'))
        <div class="mt-6 rounded-xl border border-hairline bg-surface-soft p-5" x-data="copyable(@js(session('temporary_password')['password']))">
            <p class="font-semibold text-ink">Temporary password for {{ session('temporary_password')['who'] }}</p>
            <p class="mt-1 text-sm text-body">Shown once. Give it to the voter privately; they must change it at first sign-in.</p>
            <div class="mt-3 flex items-center gap-3"><span class="hash text-base">{{ session('temporary_password')['password'] }}</span>
                <button type="button" class="btn-text text-sm" @click="copy()" x-text="copied ? 'Copied' : 'Copy'">Copy</button></div>
        </div>
    @endif

    <form method="GET" class="mt-8 flex max-w-xl gap-2">
        <label for="q" class="sr-only">Search voters</label>
        <input id="q" name="q" value="{{ $search }}" class="input h-11 rounded-full bg-surface-strong border-transparent" placeholder="Search name, student ID or email">
        <x-button variant="secondary">Search</x-button>
    </form>

    <x-bulk-removal :action="route('admin.voters.destroy-selected', request()->only('q'))"
                    :all-url="$voters->total() ? route('admin.voters.remove-all', request()->only('q')) : null"
                    :all-label="$search === '' ? 'Remove all voters' : 'Remove all matching voters'"
                    title="Remove selected voter accounts?" message="Accounts with a recorded vote will be deactivated. Accounts that have never voted will be deleted." button="Remove selected" :signup="true" />

    <div class="mt-3 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th scope="col"><span class="sr-only">Select</span></th><th>Student ID</th><th>Name</th><th>Course</th><th>Email</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($voters as $voter)
                    <tr>
                        <td>
                            <input type="checkbox" class="checkbox" name="ids[]" form="bulk-removal" value="{{ $voter->id }}"
                                   aria-label="Select {{ $voter->name }} ({{ $voter->student_id }})" data-selection-label="{{ $voter->name }} ({{ $voter->student_id }}) — {{ $voter->has_cast_ballot ? 'Deactivate account' : 'Delete account' }}">
                        </td>
                        <td class="mono">{{ $voter->student_id }}</td>
                        <td class="font-semibold">{{ $voter->name }}</td>
                        <td class="text-body">{{ trim($voter->course.' '.$voter->year_level) }}</td>
                        <td class="text-body">{{ $voter->email }}</td>
                        <td>
                            @if (! $voter->is_active)<x-badge>Inactive</x-badge>
                            @elseif ($voter->must_change_password)<x-badge tone="pending">Temp password</x-badge>
                            @else<x-badge tone="valid">Active</x-badge>@endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.voters.edit', $voter) }}" class="btn-text text-sm">Edit</a>
                            <form method="POST" action="{{ route('admin.voters.destroy', $voter) }}" class="ml-3 inline" data-confirm-title="Remove voter account?" data-confirm-message="Remove {{ $voter->name }} ({{ $voter->student_id }})? Accounts with a recorded vote are deactivated. Other accounts are deleted and any linked whitelist entry becomes available for signup again." data-confirm-action="Remove voter" data-destructive>
                                @csrf @method('DELETE')<button data-confirm-trigger disabled class="text-sm font-semibold text-tampered hover:underline">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-muted">No voters found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $voters->links() }}
</x-layouts.panel>
