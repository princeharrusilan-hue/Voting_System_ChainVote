<x-layouts.panel title="Tamper demo">
    <x-page-header eyebrow="Defense demonstration" title="Tamper demo"
        subtitle="Edit a block of the sandbox election directly in the database, the way an attacker would, then validate the chain. Real elections are never touched." />

    <div class="mt-8 grid gap-4 md:grid-cols-3">
        @foreach ([
            ['1', 'Pick an attack', '"Edit a vote" changes one ballot inside a block. "Edit and re-mine" also fixes the receipt and Merkle root and re-mines the block, but signs with a guessed key.'],
            ['2', 'Validate the chain', 'Recomputes every hash, Merkle root, proof-of-work and signature and stops at the first block that fails.'],
            ['3', 'Restore', 'Puts the original block data back so the chain is valid again. Reset builds a fresh sandbox chain.'],
        ] as $i => [$n, $h, $t])
            <div class="block-tile {{ ['block-frost', 'block-sky', 'block-periwinkle'][$i] }}"><p class="mono text-sm text-muted">{{ $n }}</p><p class="mt-2 font-semibold text-ink">{{ $h }}</p><p class="mt-1 text-sm text-body">{{ $t }}</p></div>
        @endforeach
    </div>

    <section class="mesh-dark mt-8 rounded-xl p-6 text-white shadow-float sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-6">
            <div>
                <x-chain-badge :integrity="$integrity" :dark="true" />
                <h2 class="mt-3 text-display-sm font-normal text-white">{{ $integrity->valid ? 'Chain is valid.' : 'Tampered at block #'.$integrity->firstInvalidIndex.'.' }}</h2>
                @unless ($integrity->valid)<p class="mt-2 max-w-2xl text-on-dark-soft">{{ $integrity->reason }}</p>@endunless
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.chain.validate', $election) }}">@csrf<x-button>Validate chain</x-button></form>
                @if ($tampered)
                    <form method="POST" action="{{ route('admin.tamper.restore') }}">@csrf<x-button variant="dark">Restore original data</x-button></form>
                @endif
                <form method="POST" action="{{ route('admin.tamper.reset') }}" data-confirm-title="Reset sandbox?" data-confirm-message="The sandbox chain will be rebuilt with new random ballots." data-confirm-action="Reset sandbox" data-destructive>@csrf<x-button data-confirm-trigger disabled variant="outline-dark">Reset sandbox</x-button></form>
            </div>
        </div>
    </section>

    <div class="mt-8 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th>Block</th><th>Status</th><th>Hash</th><th>Ballots</th><th class="text-right">Attack</th></tr></thead>
            <tbody>
                @foreach ($blocks as $block)
                    <tr>
                        <td class="mono font-semibold"><a href="{{ route('admin.chain.block', $block) }}" class="hover:underline">#{{ $block->block_index }}</a></td>
                        <td><x-block-status :status="$integrity->statusOf($block->block_index)" /></td>
                        <td><x-hash :value="$block->hash" /></td>
                        <td class="mono">{{ $block->ballot_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            @if ($block->block_index > 0 && $block->ballot_count > 0)
                                <form method="POST" action="{{ route('admin.tamper.block', $block) }}" class="inline">@csrf<input type="hidden" name="mode" value="edit"><x-button variant="secondary" size="sm">Edit a vote</x-button></form>
                                <form method="POST" action="{{ route('admin.tamper.block', $block) }}" class="ml-1 inline">@csrf<input type="hidden" name="mode" value="remine"><x-button variant="danger" size="sm">Edit and re-mine</x-button></form>
                            @else
                                <span class="text-sm text-muted">Genesis</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.panel>
