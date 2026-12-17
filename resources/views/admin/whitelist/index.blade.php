<x-layouts.panel title="Voter whitelist">
    <x-page-header eyebrow="Administration" title="Voter whitelist"
        subtitle="Only people on this list can create their own account. They sign up with their student ID and full name; accounts are added, verified, to upcoming and active elections.">
        <x-slot:actions>
            <x-button :href="route('admin.whitelist.template')" variant="secondary" size="sm">CSV template</x-button>
            <x-button :href="route('admin.whitelist.create')" size="sm">Add name</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <x-stat label="On whitelist" :value="$stats['total']" tone="sky" />
        <x-stat label="Accounts created" :value="$stats['claimed']" tone="aqua" />
        <x-stat label="Not yet signed up" :value="$stats['total'] - $stats['claimed']" tone="periwinkle" />
    </div>

    @if (session('import_errors'))
        <div class="mt-6 rounded-xl border border-tampered/40 p-5">
            <p class="font-semibold text-ink">{{ count(session('import_errors')) }} row(s) were skipped</p>
            <ul class="mt-2 space-y-1 text-sm text-body">@foreach (array_slice(session('import_errors'), 0, 30) as $line)<li>{{ $line }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.whitelist.import') }}" enctype="multipart/form-data" class="card mt-6 flex flex-col gap-4 sm:flex-row sm:items-end">
        @csrf
        <div class="flex-1">
            <x-form.file name="file" label="Import from CSV" accept=".csv,text/csv" hint="Columns: student_id, full_name, and optionally email, course, year_level. Student IDs already listed are skipped." required />
        </div>
        <x-button>Import</x-button>
    </form>

    <form method="GET" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="w-72"><x-form.input name="q" label="Search" :value="$search" placeholder="Name or student ID" /></div>
        <div class="w-48"><x-form.select name="status" label="Status" :options="['unclaimed' => 'Not yet signed up', 'claimed' => 'Account created']" :value="$status" placeholder="All" /></div>
        <x-button variant="secondary">Filter</x-button>
    </form>

    <x-bulk-removal :action="route('admin.whitelist.destroy-selected', request()->only('q', 'status'))"
                    :all-url="$entries->total() && $status !== 'claimed' ? route('admin.whitelist.remove-all', request()->only('q', 'status')) : null"
                    :all-label="$search === '' ? 'Remove all unclaimed entries' : 'Remove all matching unclaimed entries'"
                    title="Remove selected whitelist entries?" message="The selected students will lose permission to sign up with these entries." button="Remove selected" />

    <div class="mt-3 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th scope="col"><span class="sr-only">Select</span></th><th>Student ID</th><th>Full name</th><th>Course</th><th>Email on file</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td>
                            @if (! $entry->isClaimed())
                            <input type="checkbox" class="checkbox" name="ids[]" form="bulk-removal" value="{{ $entry->id }}"
                                   aria-label="Select {{ $entry->full_name }} ({{ $entry->student_id }})" data-selection-label="{{ $entry->full_name }} ({{ $entry->student_id }})">
                            @else
                                <span class="text-muted" aria-hidden="true">—</span><span class="sr-only">Account already created</span>
                            @endif
                        </td>
                        <td class="mono">{{ $entry->student_id }}</td>
                        <td class="font-semibold">{{ $entry->full_name }}</td>
                        <td class="text-body">{{ trim($entry->course.' '.$entry->year_level) }}</td>
                        <td class="text-body">{{ $entry->email ?? 'Any' }}</td>
                        <td>
                            @if ($entry->isClaimed())
                                <x-badge tone="valid">Signed up {{ $entry->claimed_at?->format('M j') }}</x-badge>
                            @else
                                <x-badge>Not yet</x-badge>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            @unless ($entry->isClaimed())
                                <a href="{{ route('admin.whitelist.edit', $entry) }}" class="btn-text text-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.whitelist.destroy', $entry) }}" class="ml-3 inline" data-confirm-title="Remove signup permission?" data-confirm-message="{{ $entry->full_name }} ({{ $entry->student_id }}) will be removed from the whitelist." data-confirm-action="Remove entry" data-destructive>
                                    @csrf @method('DELETE')<button data-confirm-trigger disabled class="text-sm font-semibold text-tampered hover:underline">Remove</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-muted">No names on the whitelist yet. Add them one by one or import the registrar's list.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $entries->links() }}
</x-layouts.panel>
