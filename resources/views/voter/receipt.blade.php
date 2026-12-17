<x-layouts.app title="Vote receipt" :compact="true">
    <div class="voting-page receipt-page">
        <header class="vote-header mesh-soft"><div class="cv-container">
            <x-voting-steps :current="3" />
            <h1 class="vote-title">{{ $receipt ? 'Your ballot was received.' : 'You have already voted.' }}</h1>
            <p class="vote-context">{{ $election->title }}</p>
        </div></header>
        <div class="cv-container receipt-wrap">
            @if ($receipt)
                @php
                    $groups = str_split($receipt, (int) config('voting.receipt_group_size'));
                    $receiptText = \App\Services\VoterDocuments::ballotReceipt($election->title, $receipt);
                @endphp
                <section class="receipt-ticket" x-data="copyable(@js($receipt))" aria-labelledby="ticket-heading">
                    <div class="ticket-heading"><h2 id="ticket-heading">Receipt code</h2><x-ui-icon name="receipt" :size="23" /></div>
                    <p class="ticket-instruction">Save this code to verify your receipt later. It’s shown only once.</p>
                    <div class="receipt-code" aria-label="Receipt code">@foreach ($groups as $group)<span>{{ $group }}</span>@endforeach</div>
                    <div class="ticket-actions">
                        <button type="button" class="btn btn-white" @click="copy()"><x-ui-icon name="copy" :size="16" /><span aria-live="polite" x-text="copied ? 'Copied' : 'Copy code'">Copy code</span></button>
                        <button type="button" class="btn btn-outline-dark" @click="downloadText('vote-receipt.txt', @js($receiptText))"><x-ui-icon name="download" :size="16" />Download receipt</button>
                    </div>
                    <p class="mt-3 text-sm text-white" x-cloak x-show="copyFailed" role="status">Select and copy the code, or choose Download receipt.</p>
                    <div class="receipt-status" aria-live="polite" @unless ($block) data-seal-watch="{{ route('receipt.status') }}" @endunless>
                        <span class="seal-badge"><span class="dot {{ $block ? 'bg-valid-dark' : 'bg-pending-dark' }}"></span><span data-seal-label>{{ $block ? 'Sealed in block #'.$block->block_index : 'Pending seal' }}</span></span>
                        <p data-seal-description>{{ $block ? 'Your ballot is in a blockchain block. Use your code to check it.' : 'Your vote is recorded. It’s waiting to be added to a blockchain block.' }}</p>
                    </div>
                </section>
                <div class="ticket-verify">
                    <p>Anyone with this code can check the receipt. It does not show your choices.</p>
                    <form data-receipt-check method="POST" action="{{ route('verify.check') }}">@csrf
                        <input type="hidden" name="receipt" value="{{ $receipt }}">
                        <button class="btn btn-primary">Verify receipt</button>
                    </form>
                </div>
            @else
                <p>Enter the receipt code you saved after casting your ballot.</p>
                <div class="mt-4 flex flex-wrap items-center gap-5">
                    <a class="btn btn-primary" href="{{ route('verify.show') }}">Verify receipt</a>
                    <a href="{{ route('voter.dashboard') }}" class="quiet-link">My elections</a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
