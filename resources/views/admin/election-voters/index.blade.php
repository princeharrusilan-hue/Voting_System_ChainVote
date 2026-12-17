<x-layouts.panel :title="'Voter list: '.$election->title">
    <x-page-header :eyebrow="$election->title" title="Voter list" subtitle="Who may vote in this election. The Voted column only shows that a ballot was cast, never what it contains.">
        <x-slot:actions>
            @if ($stats['verified'] < $stats['total'])
                <form method="POST" action="{{ route('admin.elections.voters.verify-all', $election) }}" data-confirm-title="Verify all voters?" data-confirm-message="All voters on the list for “{{ $election->title }}” will be marked as verified." data-confirm-action="Verify all voters">
                    @csrf @method('PATCH')<x-button data-confirm-trigger disabled variant="secondary" size="sm">Verify all</x-button>
                </form>
            @endif
            <x-button :href="route('admin.elections.show', $election)" variant="secondary" size="sm">Back to election</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <x-stat label="On list" :value="$stats['total']" tone="sky" />
        <x-stat label="Verified" :value="$stats['verified']" tone="periwinkle" />
        <x-stat label="Voted" :value="$stats['voted']" tone="aqua" />
    </div>

    @unless ($election->isClosed())
        <form method="POST" action="{{ route('admin.elections.voters.store', $election) }}" class="card mt-6 flex flex-col gap-4 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1"><x-form.select name="course" label="Add active voters" :options="$courses->mapWithKeys(fn ($c) => [$c => 'Only '.$c])->all()" placeholder="All courses" /></div>
            <div class="pb-3"><x-form.checkbox name="verify" label="Verify immediately" :checked="true" /></div>
            <x-button>Add to list</x-button>
        </form>
    @endunless

    <form method="GET" class="mt-6 flex max-w-xl gap-2">
        <label for="q" class="sr-only">Search</label>
        <input id="q" name="q" value="{{ $search }}" class="input h-11 rounded-full border-transparent bg-surface-strong" placeholder="Search name or student ID">
        <x-button variant="secondary">Search</x-button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th>Student ID</th><th>Name</th><th>Course</th><th>Verified</th><th>Voted</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="mono">{{ $row->user->student_id }}</td>
                        <td class="font-semibold">{{ $row->user->name }}</td>
                        <td class="text-body">{{ trim($row->user->course.' '.$row->user->year_level) }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.elections.voters.update', [$election, $row]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="is_verified" value="{{ $row->is_verified ? 0 : 1 }}">
                                <button class="badge hover:bg-hairline" @disabled($row->has_voted) title="{{ $row->has_voted ? 'Already voted' : 'Click to toggle' }}">
                                    <span class="dot {{ $row->is_verified ? 'bg-valid' : 'bg-pending' }}"></span>{{ $row->is_verified ? 'Verified' : 'Not verified' }}
                                </button>
                            </form>
                        </td>
                        <td>{{ $row->has_voted ? 'Yes' : 'No' }}</td>
                        <td class="text-right">
                            @unless ($row->has_voted)
                                <form method="POST" action="{{ route('admin.elections.voters.destroy', [$election, $row]) }}" data-confirm-title="Remove voter from this election?" data-confirm-message="{{ $row->user->name }} will be removed from the voter list for “{{ $election->title }}”. Their account will stay active if it is currently active." data-confirm-action="Remove from list" data-destructive>
                                    @csrf @method('DELETE')<button data-confirm-trigger disabled class="text-sm font-semibold text-tampered hover:underline">Remove</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-muted">No voters on this list yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</x-layouts.panel>
