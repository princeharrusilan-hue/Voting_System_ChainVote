<?php

namespace App\Services\Blockchain;

/**
 * Builds new blocks: genesis and normal blocks.
 *
 * Steps for a normal block (defense note):
 *   1. Sort the ballot entries by receipt hash. Receipts are random-looking,
 *      so this order has nothing to do with the order people voted.
 *   2. Serialise the entries as canonical JSON (the block "data").
 *   3. Compute the Merkle root of the receipts.
 *   4. Mine: find a nonce so the header hash meets the difficulty.
 *   5. Sign the hash with the authority key.
 */
final class BlockBuilder
{
    public function __construct(
        private readonly ProofOfWork $pow,
        private readonly BlockSigner $signer,
    ) {}

    public function genesis(int $electionId, int $timestampMs, int $difficulty): Block
    {
        return $this->build(
            electionId: $electionId,
            index: 0,
            previousHash: Block::GENESIS_PREVIOUS_HASH,
            entries: [],
            timestampMs: $timestampMs,
            difficulty: $difficulty,
        );
    }

    /**
     * @param  list<array{receipt: string, ballot: array}>  $entries
     */
    public function next(Block $previous, array $entries, int $timestampMs, int $difficulty): Block
    {
        return $this->build(
            electionId: $previous->electionId,
            index: $previous->index + 1,
            previousHash: $previous->hash,
            entries: $entries,
            timestampMs: $timestampMs,
            difficulty: $difficulty,
        );
    }

    /**
     * @param  list<array{receipt: string, ballot: array}>  $entries
     */
    private function build(
        int $electionId,
        int $index,
        string $previousHash,
        array $entries,
        int $timestampMs,
        int $difficulty,
    ): Block {
        // 1. order by receipt (hides arrival order)
        usort($entries, fn (array $a, array $b) => strcmp($a['receipt'], $b['receipt']));

        // 2. canonical data
        $data = CanonicalJson::encode(array_values($entries));

        // 3. Merkle root of receipts
        $merkleRoot = MerkleTree::root(array_column($entries, 'receipt'));

        // 4. proof-of-work
        $mined = $this->pow->mine(
            fn (int $nonce) => Block::hashHeader($electionId, $index, $timestampMs, $previousHash, $merkleRoot, $difficulty, $nonce),
            $difficulty,
        );

        // 5. authority seal
        $signature = $this->signer->sign($mined['hash']);

        return new Block(
            electionId: $electionId,
            index: $index,
            timestamp: $timestampMs,
            previousHash: $previousHash,
            merkleRoot: $merkleRoot,
            difficulty: $difficulty,
            nonce: $mined['nonce'],
            hash: $mined['hash'],
            signature: $signature,
            data: $data,
            ballotCount: count($entries),
        );
    }
}
