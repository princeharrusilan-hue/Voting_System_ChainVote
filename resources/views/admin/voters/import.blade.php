<x-layouts.panel title="Import voters">
    <x-page-header eyebrow="Voters" title="Import voters from CSV" subtitle="Existing student IDs are skipped (and can still be added to the selected election). New voters get a random temporary password." />

    @if (session('has_credentials'))
        <div class="mt-6 rounded-xl border border-hairline bg-surface-soft p-5">
            <p class="font-semibold text-ink">Temporary passwords are ready.</p>
            <p class="mt-1 text-sm text-body">Download them now. The file can be downloaded only once and is not stored on the server.</p>
            <x-button :href="route('admin.voters.import.credentials')" size="sm" class="mt-3">Download credentials CSV</x-button>
        </div>
    @endif

    @if (session('import_errors'))
        <div class="mt-6 rounded-xl border border-tampered/40 p-5">
            <p class="font-semibold text-ink">{{ count(session('import_errors')) }} row(s) were skipped</p>
            <ul class="mt-2 space-y-1 text-sm text-body">
                @foreach (array_slice(session('import_errors'), 0, 30) as $line)<li>{{ $line }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <form method="POST" action="{{ route('admin.voters.import.store') }}" enctype="multipart/form-data" class="card space-y-6">
            @csrf
            <x-form.file name="file" label="CSV file" accept=".csv,text/csv" hint="Up to {{ config('voting.uploads.csv_max_kb') / 1024 }} MB." required />
            <x-form.select name="election_id" label="Also add to election" :options="$elections->pluck('title', 'id')->all()" placeholder="Do not add" />
            <x-form.checkbox name="auto_verify" label="Mark added voters as verified" :checked="true" />
            <x-button>Import</x-button>
        </form>
        <div class="block-tile block-ice">
            <p class="font-semibold text-ink">Required columns</p>
            <p class="mt-2 font-mono text-[13px] text-ink">student_id,name,email,course,year_level</p>
            <pre class="mt-3 overflow-x-auto rounded-md bg-canvas p-3 font-mono text-[12px] text-body">2023-12345,Juan Dela Cruz,juan@school.edu.ph,BSIT,3
2023-12346,Maria Santos,maria@school.edu.ph,BSCS,2</pre>
            <x-button :href="route('admin.voters.import.template')" variant="secondary" size="sm" class="mt-4">Download template</x-button>
        </div>
    </div>
</x-layouts.panel>
