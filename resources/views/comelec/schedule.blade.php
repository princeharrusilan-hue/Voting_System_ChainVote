<x-layouts.panel title="Schedule">
    <x-page-header :eyebrow="$election->title" title="Election schedule" subtitle="Voting is only accepted between these times (Asia/Manila). Every change is recorded in the audit log." />
    <form method="POST" action="{{ route('comelec.schedule.update', $election) }}" class="mt-8 max-w-2xl">
        @csrf
        @method('PUT')
        @php $started = $election->isActive() && ! $election->hasNotStarted(); @endphp
        <div class="card space-y-6">
            <div class="flex items-center gap-2"><x-election-status :election="$election" /></div>
            <div class="grid gap-6 sm:grid-cols-2">
                <x-form.input name="start_at" type="datetime-local" label="Voting starts" :value="$election->start_at->format('Y-m-d\TH:i')" required :readonly="$started"
                    :hint="$started ? 'Voting has started; the start time is fixed.' : null" />
                <x-form.input name="end_at" type="datetime-local" label="Voting ends" :value="$election->end_at->format('Y-m-d\TH:i')" required />
            </div>
        </div>
        <div class="mt-6"><x-button>Save schedule</x-button></div>
    </form>
</x-layouts.panel>
