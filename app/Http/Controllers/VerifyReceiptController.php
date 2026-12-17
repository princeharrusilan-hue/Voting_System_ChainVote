<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyReceiptRequest;
use App\Models\Ballot;
use App\Models\Block;
use App\Services\Blockchain\Blockchain;
use App\Services\Blockchain\MerkleTree;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Public receipt check. It answers only: was this ballot recorded, is it
 * sealed in a block, and is the chain intact? It never shows choices.
 */
class VerifyReceiptController extends Controller
{
    public function show(): View
    {
        return view('public.verify', ['result' => null, 'receipt' => null]);
    }

    public function check(VerifyReceiptRequest $request, Blockchain $chain): View|JsonResponse
    {
        $receipt = $request->validated('receipt');

        // 1. Look in the chain itself (receipt is validated hex, safe in LIKE).
        $block = Block::with('election')
            ->where('data', 'like', '%"receipt":"'.$receipt.'"%')
            ->orderBy('block_index')
            ->first();

        if ($block) {
            $receipts = $block->toChainBlock()->receipts();
            $position = array_search($receipt, $receipts, true);
            $proof = $position === false ? [] : MerkleTree::proof($receipts, $position);
            $integrity = $chain->validate($block->election);

            $proofValid = $position !== false && MerkleTree::verify($receipt, $proof, $block->merkle_root);
            if ($request->expectsJson()) {
                return response()->json(['state' => $integrity->valid && $proofValid ? 'sealed' : 'unverified', 'block' => $block->block_index])->header('Cache-Control', 'private, no-store');
            }

            return view('public.verify', [
                'receipt' => $receipt,
                'result' => [
                    'state' => 'sealed',
                    'election' => $block->election,
                    'block' => $block,
                    'proof' => $proof,
                    'proof_valid' => $proofValid,
                    'integrity' => $integrity,
                ],
            ]);
        }

        // 2. Not sealed yet: is it waiting in the pending pool?
        $pending = Ballot::with('election')->where('receipt_hash', $receipt)->whereNull('block_id')->first();

        if ($request->expectsJson()) {
            return response()->json(['state' => $pending ? 'pending' : 'not_found'])->header('Cache-Control', 'private, no-store');
        }

        return view('public.verify', [
            'receipt' => $receipt,
            'result' => $pending
                ? ['state' => 'pending', 'election' => $pending->election]
                : ['state' => 'not_found'],
        ]);
    }
}
