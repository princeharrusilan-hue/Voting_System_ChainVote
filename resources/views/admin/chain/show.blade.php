<x-layouts.panel :title="'Block #'.$block->block_index">
    @php $names = $election->candidates()->pluck('candidates.name', 'candidates.id'); $positions = $election->positions()->pluck('title', 'id'); @endphp
    <x-page-header :eyebrow="$election->title" :title="'Block #'.$block->block_index">
        <x-slot:actions>
            @if ($previous)<x-button :href="route('admin.chain.block', $previous)" variant="secondary" size="sm">← #{{ $previous->block_index }}</x-button>@endif
            @if ($next)<x-button :href="route('admin.chain.block', $next)" variant="secondary" size="sm">#{{ $next->block_index }} →</x-button>@endif
            <x-button :href="route('admin.chain.index', $election)" variant="secondary" size="sm">Back to chain</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-block-card class="mt-8" :block="$block" :status="$status" :link="false" />

    @if ($status !== 'valid')
        <p class="mt-4 rounded-md border border-tampered/40 px-4 py-3 text-sm text-ink" role="alert">
            {{ $status === 'tampered' ? $integrity->reason : 'This block comes after a tampered block, so it cannot be trusted.' }}
        </p>
    @endif

    <section class="card mt-6">
        <h2 class="text-title-md font-semibold">Recompute the hash yourself</h2>
        <p class="mt-1 text-sm text-body">The block hash is SHA-256 of these header fields joined by "|". Run <span class="hash">echo -n "&lt;header&gt;" | sha256sum</span> to check.</p>
        <p class="mt-4 rounded-md bg-surface-soft p-4 font-mono text-[13px] break-all text-ink">{{ $header }}</p>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Stored hash</dt><dd class="mt-1"><x-hash :value="$block->hash" :full="true" /></dd></div>
            <div><dt class="text-muted">Recomputed hash</dt><dd class="mt-1"><x-hash :value="$recomputed" :full="true" /></dd></div>
            <div><dt class="text-muted">Match</dt><dd class="mt-1 font-semibold {{ hash_equals($block->hash, $recomputed) ? 'text-valid' : 'text-tampered' }}">{{ hash_equals($block->hash, $recomputed) ? 'Yes' : 'No' }}</dd></div>
            <div><dt class="text-muted">Proof-of-work ({{ $block->difficulty }} leading zeros)</dt><dd class="mt-1 font-semibold {{ $meetsDifficulty ? 'text-valid' : 'text-tampered' }}">{{ $meetsDifficulty ? 'Satisfied' : 'Not satisfied' }}</dd></div>
        </dl>
    </section>

    <section class="mt-6">
        <h2 class="text-title-md font-semibold">Ballots in this block ({{ count($entries) }})</h2>
        <p class="mt-1 text-sm text-body">Anonymous: each entry holds only a receipt, a random salt and the choices. Sorted by receipt, not by voting time.</p>
        <div class="mt-4 overflow-x-auto rounded-xl border border-hairline">
            <table class="table">
                <thead><tr><th>Receipt</th><th>Choices</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="align-top"><x-hash :value="$entry['receipt'] ?? ''" /></td>
                            <td class="text-body">
                                @foreach ($entry['ballot']['selections'] ?? [] as $s)
                                    <span class="mr-4 inline-block whitespace-nowrap"><span class="text-muted">{{ $positions[$s['position_id']] ?? 'Position '.$s['position_id'] }}:</span>
                                        {{ $s['candidate_id'] === null ? 'Abstain' : ($names[$s['candidate_id']] ?? 'Unknown #'.$s['candidate_id']) }}</span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-8 text-center text-muted">{{ $block->block_index === 0 ? 'The genesis block holds no ballots.' : 'No readable ballots.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.panel>
