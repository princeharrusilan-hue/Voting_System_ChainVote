<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\ChainAnchor;
use App\Models\Election;
use App\Services\AuditLogger;
use App\Services\Blockchain\Blockchain;
use App\Services\Blockchain\ProofOfWork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-only view of the chain: blocks, hashes, links and integrity.
 * Ballot payloads contain no identity, so showing them reveals nothing
 * about who voted for whom.
 */
class BlockchainExplorerController extends Controller
{
    public function __construct(
        private readonly Blockchain $chain,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Election $election): View
    {
        Gate::authorize('view-chain');

        return view('admin.chain.index', [
            'election' => $election,
            'blocks' => $election->blocks()->orderByDesc('block_index')->paginate(12),
            'integrity' => $this->chain->validate($election),
            'pending' => $this->chain->pendingCount($election),
            'anchors' => $election->anchors()->with('exporter')->take(5)->get(),
            'elections' => Election::orderByDesc('is_demo')->latest('start_at')->get(['id', 'title', 'is_demo']),
        ]);
    }

    public function show(Block $block): View
    {
        Gate::authorize('view-chain');

        $previous = Block::where('election_id', $block->election_id)->where('block_index', $block->block_index - 1)->first();
        $next = Block::where('election_id', $block->election_id)->where('block_index', $block->block_index + 1)->first();
        $chainBlock = $block->toChainBlock();
        $integrity = $this->chain->validate($block->election);

        try {
            $entries = $chainBlock->entries();
        } catch (\JsonException) {
            $entries = [];
        }

        return view('admin.chain.show', [
            'block' => $block,
            'election' => $block->election,
            'previous' => $previous,
            'next' => $next,
            'entries' => $entries,
            'header' => \App\Services\Blockchain\Block::header(
                $chainBlock->electionId, $chainBlock->index, $chainBlock->timestamp, $chainBlock->previousHash,
                $chainBlock->merkleRoot, $chainBlock->difficulty, $chainBlock->nonce,
            ),
            'recomputed' => $chainBlock->computeHash(),
            'meetsDifficulty' => ProofOfWork::meetsDifficulty($block->hash, $block->difficulty),
            'status' => $integrity->statusOf($block->block_index),
            'integrity' => $integrity,
        ]);
    }

    public function validateChain(Election $election): RedirectResponse
    {
        Gate::authorize('view-chain');

        $result = $this->chain->validate($election);
        $this->audit->log('chain.validated', $election, $result->valid ? 'valid' : "tampered at #{$result->firstInvalidIndex}", [
            'valid' => $result->valid,
            'blocks' => $result->blockCount,
            'first_invalid' => $result->firstInvalidIndex,
        ]);

        return back()->with($result->valid ? 'status' : 'error', $result->valid
            ? "Chain is valid: all {$result->blockCount} blocks re-hashed and verified."
            : "Chain is TAMPERED at block #{$result->firstInvalidIndex}. {$result->reason}");
    }

    public function seal(Election $election): RedirectResponse
    {
        Gate::authorize('view-chain');
        abort_if($election->is_demo, 404);

        $pending = $this->chain->pendingCount($election);
        $blocks = $this->chain->seal($election, force: true);
        $this->audit->log('chain.sealed', $election, "{$blocks} block(s), {$pending} ballot(s)");

        return back()->with('status', $blocks ? "Sealed {$pending} ballot(s) into {$blocks} new block(s)." : 'There were no pending ballots to seal.');
    }

    /**
     * Download the current chain head as JSON and record the anchor.
     * Publish this file (bulletin board, signed printout, public repo).
     */
    public function anchor(Request $request, Election $election): StreamedResponse|RedirectResponse
    {
        Gate::authorize('view-chain');

        $head = $this->chain->latestBlock($election);
        if (! $head) {
            return back()->with('error', 'This election has no blocks yet.');
        }

        ChainAnchor::create([
            'election_id' => $election->id,
            'block_index' => $head->block_index,
            'head_hash' => $head->hash,
            'method' => 'export',
            'exported_by' => $request->user()->id,
        ]);
        $this->audit->log('chain.anchored', $election, "head #{$head->block_index}");

        $payload = [
            'system' => config('app.name'),
            'election_id' => $election->id,
            'election' => $election->title,
            'head_block_index' => $head->block_index,
            'head_hash' => $head->hash,
            'block_count' => $election->blocks()->count(),
            'exported_at' => now()->toIso8601String(),
            'note' => 'Publish this value. A rebuilt chain will not reproduce this head hash.',
        ];

        return response()->streamDownload(
            fn () => print (json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)),
            "chain-anchor-election-{$election->id}-block-{$head->block_index}.json",
            ['Content-Type' => 'application/json'],
        );
    }
}
