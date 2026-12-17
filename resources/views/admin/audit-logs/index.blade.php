<x-layouts.panel title="Audit log">
    <x-page-header eyebrow="Administration" title="Audit log" subtitle="Every admin and COMELEC action. Casting a vote is deliberately not logged per user." />

    <form method="GET" class="mt-8 flex flex-wrap items-end gap-3">
        <div class="w-56"><x-form.select name="action" label="Area" :options="$groups->mapWithKeys(fn ($g) => [$g => $g])->all()" :value="$action" placeholder="All areas" /></div>
        <div class="w-48"><x-form.select name="role" label="Role" :options="['admin' => 'Admin', 'comelec' => 'COMELEC']" :value="$role" placeholder="All roles" /></div>
        <x-button variant="secondary">Filter</x-button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Subject</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="mono whitespace-nowrap text-body">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'System' }} @if ($log->role)<span class="text-muted">· {{ $log->role }}</span>@endif</td>
                        <td><span class="hash">{{ $log->action }}</span></td>
                        <td class="text-body">{{ $log->subjectLabel() }}</td>
                        <td class="text-body">{{ $log->description }}</td>
                        <td class="mono text-muted">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-muted">No entries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layouts.panel>
