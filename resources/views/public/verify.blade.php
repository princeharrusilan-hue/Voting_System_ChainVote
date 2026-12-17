<x-layouts.app title="Verify receipt">
    <section class="verify-page">
        <h1 class="vote-title">Verify receipt</h1>
        @if ($result)
            <section class="verify-result mt-5" aria-labelledby="verification-outcome">
                @if ($result['state'] === 'sealed')
                    @php $ok = $result['integrity']->valid && $result['proof_valid']; @endphp
                    <div class="card-dark overflow-hidden">
                        <h2 id="verification-outcome" class="text-display-sm font-normal text-white">
                            {{ $ok ? 'Sealed in block #'.$result['block']->block_index : 'Verification needs attention' }}
                        </h2>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                            <p class="font-semibold text-white">{{ $result['election']->title }}</p>
                            <x-chain-badge :integrity="$result['integrity']" :dark="true" />
                        </div>
                        <p class="mt-2 text-on-dark-soft">Sealed <x-election-time :at="$result['block']->sealedAt()" /></p>

                        <details class="mt-5 border-t border-white/20 pt-4"><summary class="cursor-pointer text-sm font-semibold text-white">Verification details</summary>
                        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div><dt class="text-on-dark-soft">Block hash</dt><dd class="mt-1"><x-hash :value="$result['block']->hash" :dark="true" /></dd></div>
                            <div><dt class="text-on-dark-soft">Merkle root</dt><dd class="mt-1"><x-hash :value="$result['block']->merkle_root" :dark="true" /></dd></div>
                            <div><dt class="text-on-dark-soft">Ballots in block</dt><dd class="mono mt-1 text-white">{{ $result['block']->ballot_count }}</dd></div>
                            <div><dt class="text-on-dark-soft">Merkle proof</dt><dd class="mt-1 text-white">{{ $result['proof_valid'] ? 'Verified ('.count($result['proof']).' steps)' : 'Failed' }}</dd></div>
                            <div><dt class="text-on-dark-soft">Previous block hash</dt><dd class="mt-1"><x-hash :value="$result['block']->previous_hash" :dark="true" /></dd></div>
                        </dl>
                        @php
                            $record = $result['block'];
                            $evidence = ['receipt' => $receipt, 'proof' => $result['proof'], 'hash' => $record->hash,
                                'header' => [$record->election_id, $record->block_index, $record->timestamp, $record->previous_hash,
                                    $record->merkle_root, $record->difficulty, $record->nonce]];
                        @endphp
                        <div class="browser-check" x-data="receiptProof(@js($evidence))">
                            <button class="btn btn-white btn-sm" type="button" @click="verify()" :disabled="checking">Recheck proof on this device</button>
                            <p class="mt-2 text-sm text-white" aria-live="polite" x-text="message"></p>
                        </div></details>

                        @if ($result['integrity']->valid && ! $result['proof_valid'])
                            <p class="mt-4 text-sm text-white">The receipt proof does not match the block. Contact COMELEC with your code.</p>
                        @endif
                        @if (! $result['integrity']->valid)
                            <p class="mt-6 rounded-md border border-tampered-dark/50 px-4 py-3 text-sm text-white">
                                Chain check failed at block #{{ $result['integrity']->firstInvalidIndex }}. Contact COMELEC with your receipt code.
                            </p>
                        @endif
                    </div>

                    @if ($result['proof'])
                        <details class="proof-explainer">
                            <summary class="cursor-pointer font-semibold text-ink">How the Merkle proof works</summary>
                            <p class="mt-3 text-sm text-body">Starting from your receipt, each step combines the current hash with a sibling hash and hashes them again. If the final result equals the block's Merkle root, your receipt is part of that block, and no other ballot had to be revealed.</p>
                            <ol class="mt-4 space-y-2 text-sm">
                                <li class="flex flex-wrap items-center gap-2"><span class="mono text-muted">start</span><x-hash :value="$receipt" /></li>
                                @foreach ($result['proof'] as $i => $step)
                                    <li class="flex flex-wrap items-center gap-2"><span class="mono text-muted">{{ $i + 1 }}</span><span class="text-body">combine with {{ $step['position'] }} sibling</span><x-hash :value="$step['hash']" /></li>
                                @endforeach
                                <li class="flex flex-wrap items-center gap-2"><span class="mono text-muted">root</span><x-hash :value="$result['block']->merkle_root" /></li>
                            </ol>
                        </details>
                    @endif
                @elseif ($result['state'] === 'pending')
                    <div class="card">
                        <h2 id="verification-outcome" class="text-xl font-semibold text-ink">Pending seal</h2>
                        <p class="mt-2 font-semibold text-body">{{ $result['election']->title }}</p>
                        <p class="mt-2 text-body">Your vote is recorded. It’s waiting to be added to a blockchain block.</p>
                        <p class="mt-2 text-sm text-muted">Check again later for the block number.</p>
                    </div>
                @else
                    <div class="card">
                        <h2 id="verification-outcome" class="text-xl font-semibold">No ballot matches this receipt.</h2>
                        <p class="mt-2 text-body">Copy the full code from your saved receipt and try again. If it still cannot be found, contact COMELEC with the code.</p>
                    </div>
                @endif
                @if (in_array($result['state'], ['pending', 'sealed'], true))
                    @php $verificationText = \App\Services\VoterDocuments::verification($receipt, $result); @endphp
                    <button x-data type="button" class="btn btn-secondary mt-4" @click="downloadText('receipt-verification.txt', @js($verificationText))">
                        <x-ui-icon name="download" :size="16" />Download verification
                    </button>
                @endif
            </section>
        @endif

        <form method="POST" action="{{ route('verify.check') }}" class="verify-form">
            @csrf
            <label for="receipt" class="label">Receipt code</label>
            <p id="receipt-hint" class="mb-3 text-sm text-muted">Enter all 64 characters from your receipt. You can include spaces.</p>
            <div class="flex flex-col gap-3 sm:flex-row">
                <input id="receipt" name="receipt" value="{{ old('receipt', $receipt) }}" required autocomplete="off" autocapitalize="none" spellcheck="false"
                       class="input min-w-0 font-mono" aria-describedby="receipt-hint @error('receipt') receipt-error @enderror" @error('receipt') aria-invalid="true" @enderror>
                <x-button class="shrink-0">Verify receipt</x-button>
            </div>
            @error('receipt')<p class="error" id="receipt-error" role="alert">{{ $message }}</p>@enderror
        </form>
    </section>
</x-layouts.app>
