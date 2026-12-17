<?php

namespace App\Services\Blockchain;

use JsonException;

/**
 * "Validate Chain": recompute everything and report the first tampered block.
 *
 * For every block, in order, seven checks (defense note):
 *
 *   1. Index      block_index is previous index + 1 (genesis is 0)
 *   2. Link       previous_hash equals the previous block's hash
 *   3. Ballots    every ballot re-hashes to its receipt; count matches
 *   4. Merkle     recomputed Merkle root equals the stored merkle_root
 *   5. Hash       recomputed header hash equals the stored hash
 *   6. Work       hash starts with `difficulty` zeros
 *   7. Seal       HMAC signature is valid for this server's key
 *
 * The first block that fails is marked "tampered" with a reason. Every
 * block after it is marked "untrusted", because it is linked to bad data.
 */
final class ChainValidator
{
    public function __construct(
        private readonly BlockSigner $signer,
    ) {}

    /**
     * @param  iterable<Block>  $blocks  ordered by block_index ascending
     */
    public function validate(iterable $blocks, ?int $expectedElectionId = null): ChainValidationResult
    {
        $statuses = [];
        $previous = null;
        $firstInvalid = null;
        $reason = null;
        $count = 0;
        $headHash = null;

        foreach ($blocks as $position => $block) {
            $count++;
            $headHash = $block->hash;

            if ($firstInvalid !== null) {
                $statuses[$block->index] = ChainValidationResult::STATUS_UNTRUSTED;

                continue;
            }

            $problem = $this->check($block, $previous, $count - 1, $expectedElectionId);

            if ($problem !== null) {
                $firstInvalid = $block->index;
                $reason = $problem;
                $statuses[$block->index] = ChainValidationResult::STATUS_TAMPERED;
            } else {
                $statuses[$block->index] = ChainValidationResult::STATUS_VALID;
            }

            $previous = $block;
        }

        if ($count === 0) {
            return new ChainValidationResult(false, 0, null, 'The chain has no genesis block.', [], null, self::nowMs());
        }

        return new ChainValidationResult(
            valid: $firstInvalid === null,
            blockCount: $count,
            firstInvalidIndex: $firstInvalid,
            reason: $reason,
            statuses: $statuses,
            headHash: $headHash,
            checkedAtMs: self::nowMs(),
        );
    }

    /**
     * Returns null when the block passes, otherwise a human-readable reason.
     */
    public function check(Block $block, ?Block $previous, int $expectedIndex, ?int $expectedElectionId = null): ?string
    {
        if ($expectedElectionId !== null && $block->electionId !== $expectedElectionId) {
            return "Block #{$block->index} belongs to a different election.";
        }

        // 1. Index
        if ($block->index !== $expectedIndex) {
            return "Block index is {$block->index}, expected {$expectedIndex}: a block was removed or inserted.";
        }

        // 2. Link
        $expectedPrevious = $previous?->hash ?? Block::GENESIS_PREVIOUS_HASH;
        if (! hash_equals($expectedPrevious, $block->previousHash)) {
            return "Broken link: previous_hash of block #{$block->index} does not match the hash of block #".($block->index - 1).'.';
        }

        // 3. Ballots
        try {
            $entries = $block->entries();
        } catch (JsonException) {
            return "Block #{$block->index} data is not valid JSON.";
        }

        if (count($entries) !== $block->ballotCount) {
            return "Block #{$block->index} says it holds {$block->ballotCount} ballots but contains ".count($entries).'.';
        }

        foreach ($entries as $i => $entry) {
            if (! isset($entry['receipt'], $entry['ballot']) || ! is_array($entry['ballot'])) {
                return "Ballot #{$i} in block #{$block->index} is malformed.";
            }

            $recomputed = hash('sha256', CanonicalJson::encode($entry['ballot']));
            if (! hash_equals($entry['receipt'], $recomputed)) {
                return "Ballot data changed in block #{$block->index}: a ballot no longer matches its receipt.";
            }
        }

        // 4. Merkle root
        $merkle = MerkleTree::root(array_column($entries, 'receipt'));
        if (! hash_equals($block->merkleRoot, $merkle)) {
            return "Merkle root mismatch in block #{$block->index}: the set of ballots was changed.";
        }

        // 5. Header hash
        if (! hash_equals($block->hash, $block->computeHash())) {
            return "Hash mismatch in block #{$block->index}: a header field (time, nonce, root or link) was edited.";
        }

        // 6. Proof-of-work
        if (! ProofOfWork::meetsDifficulty($block->hash, $block->difficulty)) {
            return "Block #{$block->index} does not satisfy its proof-of-work difficulty.";
        }

        // 7. Authority seal
        if (! $this->signer->verify($block->hash, $block->signature)) {
            return "Invalid authority signature on block #{$block->index}: it was not sealed by this server.";
        }

        return null;
    }

    private static function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }
}
