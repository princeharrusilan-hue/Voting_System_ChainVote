<x-layouts.panel :title="'Blockchain: '.$election->title">
    <x-page-header eyebrow="Blockchain explorer" :title="$election->title">
        <x-slot:actions>
            <form method="GET" x-data class="w-full sm:w-auto">
                <label for="switch-election" class="sr-only">Switch election</label>
                <select id="switch-election" class="input h-9 w-full rounded-full pr-10 text-sm sm:w-64" @change="window.location = $event.target.value">
                    @foreach ($elections as $option)
                        <option value="{{ route('admin.chain.index', $option) }}" @selected($option->id === $election->id)>{{ $option->title }}{{ $option->is_demo ? ' (demo)' : '' }}</option>
                    @endforeach
                </select>
            </form>
        </x-slot:actions>
    </x-page-header>

    {{-- Integrity panel --}}
    <section class="mesh-dark mt-8 rounded-xl p-6 text-white shadow-float sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-6">
            <div>
                <x-chain-badge :integrity="$integrity" :dark="true" />
                <h2 class="mt-3 text-display-sm font-normal text-white">
                    {{ $integrity->valid ? 'All '.$integrity->blockCount.' blocks verified.' : 'Tampering detected at block #'.$integrity->firstInvalidIndex.'.' }}
                </h2>
                <p class="mt-2 max-w-2xl text-on-dark-soft">
                    {{ $integrity->valid ? 'Every ballot re-hashes to its receipt, every Merkle root, hash, proof-of-work and signature checks out, and every block links to the one before it.' : $integrity->reason }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.chain.validate', $election) }}">@csrf<x-button>Validate chain</x-button></form>
                @unless ($election->is_demo)
                    @if ($pending > 0)
                        <form method="POST" action="{{ route('admin.chain.seal', $election) }}" data-confirm-title="Seal pending ballots?" data-confirm-message="{{ $pending }} pending ballot(s) will be sealed now. Sealing a small batch makes its timing easier to guess." data-confirm-action="Seal ballots">
                            @csrf<x-button data-confirm-trigger disabled variant="dark">Seal pending ({{ $pending }})</x-button>
                        </form>
                    @endif
                @endunless
                <x-button :href="route('admin.chain.anchor', $election)" variant="outline-dark">Export anchor</x-button>
            </div>
        </div>
        <dl class="mt-8 grid grid-cols-2 gap-6 border-t border-white/10 pt-6 sm:grid-cols-4">
            <div><dt class="eyebrow text-on-dark-soft">Blocks</dt><dd class="mono mt-2 text-[24px]">{{ $integrity->blockCount }}</dd></div>
            <div><dt class="eyebrow text-on-dark-soft">Pending ballots</dt><dd class="mono mt-2 text-[24px]">{{ $pending }}</dd></div>
            <div><dt class="eyebrow text-on-dark-soft">Difficulty</dt><dd class="mono mt-2 text-[24px]">{{ config('blockchain.difficulty') }}</dd></div>
            <div><dt class="eyebrow text-on-dark-soft">Head hash</dt><dd class="mt-2">@if ($integrity->headHash)<x-hash :value="$integrity->headHash" :dark="true" />@else<span class="text-on-dark-soft">none</span>@endif</dd></div>
        </dl>
    </section>

    <div class="mt-10 grid gap-8 lg:grid-cols-[1fr_280px]">
        {{-- The chain, newest first, joined by a vertical line --}}
        <div class="relative">
            <div class="absolute top-6 bottom-6 left-6 w-px bg-hairline" aria-hidden="true"></div>
            <ol class="relative space-y-4">
                @foreach ($blocks as $block)
                    <li class="pl-12">
                        <span class="absolute left-[19px] mt-7 h-3 w-3 rounded-full border-2 border-canvas {{ $integrity->statusOf($block->block_index) === 'valid' ? 'bg-primary' : ($integrity->statusOf($block->block_index) === 'tampered' ? 'bg-tampered' : 'bg-pending') }}" aria-hidden="true"></span>
                        <x-block-card :block="$block" :status="$integrity->statusOf($block->block_index)" />
                    </li>
                @endforeach
            </ol>
            {{ $blocks->links() }}
        </div>

        <aside class="space-y-6">
            <div class="block-tile block-ice">
                <p class="font-semibold text-ink">Reading a block</p>
                <ul class="mt-3 space-y-2 text-sm text-body">
                    <li><span class="font-semibold text-ink">Previous</span> must equal the hash of the block below it.</li>
                    <li><span class="font-semibold text-ink">Merkle root</span> summarises every ballot in the block.</li>
                    <li><span class="font-semibold text-ink">Hash</span> starts with {{ config('blockchain.difficulty') }} zeros because the block was mined.</li>
                </ul>
            </div>
            <div class="block-tile block-periwinkle">
                <p class="font-semibold text-ink">Anchors</p>
                <p class="mt-1 text-sm text-body">Published head hashes. A rebuilt chain would not match these.</p>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse ($anchors as $anchor)
                        <li><x-hash :value="$anchor->head_hash" /><span class="mt-1 block text-muted">#{{ $anchor->block_index }} · {{ $anchor->method }} · {{ $anchor->created_at?->format('M j, H:i') }}</span></li>
                    @empty
                        <li class="text-muted">No anchors yet.</li>
                    @endforelse
                </ul>
            </div>
        </aside>
    </div>
</x-layouts.panel>
