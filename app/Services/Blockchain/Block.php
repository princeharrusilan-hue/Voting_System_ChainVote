<?php

namespace App\Services\Blockchain;

/**
 * One block of the chain, as a plain value object.
 *
 * BLOCK HEADER (what gets hashed and mined):
 *
 *   election_id | block_index | timestamp | previous_hash | merkle_root | difficulty | nonce
 *
 * The ballots themselves are not in the header; they are summarised by the
 * merkle_root. Changing any ballot changes the Merkle root, which changes
 * this block's hash, which breaks the previous_hash link of the next block.
 * That chain reaction is what makes tampering detectable.
 */
final class Block
{
    /** previous_hash used by the genesis block (there is no block before it). */
    public const GENESIS_PREVIOUS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    public function __construct(
        public readonly int $electionId,
        public readonly int $index,
        public readonly int $timestamp,       // unix time in milliseconds
        public readonly string $previousHash,
        public readonly string $merkleRoot,
        public readonly int $difficulty,
        public readonly int $nonce,
        public readonly string $hash,
        public readonly string $signature,
        public readonly string $data,         // canonical JSON list of ballot entries
        public readonly int $ballotCount,
    ) {}

    /**
     * The exact string that is hashed. Fields are joined with "|" in a fixed
     * order so anyone can recompute the hash by hand.
     */
    public static function header(
        int $electionId,
        int $index,
        int $timestamp,
        string $previousHash,
        string $merkleRoot,
        int $difficulty,
        int $nonce,
    ): string {
        return implode('|', [$electionId, $index, $timestamp, $previousHash, $merkleRoot, $difficulty, $nonce]);
    }

    public static function hashHeader(
        int $electionId,
        int $index,
        int $timestamp,
        string $previousHash,
        string $merkleRoot,
        int $difficulty,
        int $nonce,
    ): string {
        return hash('sha256', self::header($electionId, $index, $timestamp, $previousHash, $merkleRoot, $difficulty, $nonce));
    }

    /**
     * Recompute this block's hash from its stored fields.
     */
    public function computeHash(): string
    {
        return self::hashHeader(
            $this->electionId,
            $this->index,
            $this->timestamp,
            $this->previousHash,
            $this->merkleRoot,
            $this->difficulty,
            $this->nonce,
        );
    }

    public function isGenesis(): bool
    {
        return $this->index === 0;
    }

    /**
     * Decoded ballot entries: list of ['receipt' => string, 'ballot' => array].
     *
     * @return list<array{receipt: string, ballot: array}>
     */
    public function entries(): array
    {
        $decoded = CanonicalJson::decode($this->data);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return list<string>
     */
    public function receipts(): array
    {
        return array_map(fn (array $entry) => (string) ($entry['receipt'] ?? ''), $this->entries());
    }
}
