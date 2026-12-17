<?php

namespace App\Services\Blockchain;

use InvalidArgumentException;

/**
 * Authority seal for blocks (the "proof-of-authority" half of the design).
 *
 * HOW IT WORKS (defense note):
 * After a block is mined, the server computes
 *
 *     signature = HMAC-SHA256(block hash, BLOCKCHAIN_SIGNING_KEY)
 *
 * The key lives in the .env file, not in the database. Anyone can re-mine
 * a block, but only someone holding the key can produce a matching
 * signature. So a person who can edit the database (leaked dump, SQL
 * injection, a curious DB admin) still cannot forge a valid chain.
 *
 * Limit: someone with access to BOTH the database and the .env file could
 * rebuild everything. External hash anchoring covers that case.
 */
final class BlockSigner
{
    public function __construct(
        #[\SensitiveParameter] private readonly string $key,
    ) {
        if (strlen($key) < 32) {
            throw new InvalidArgumentException(
                'BLOCKCHAIN_SIGNING_KEY is missing or too short. Run: php artisan chain:key'
            );
        }
    }

    public function sign(string $blockHash): string
    {
        return hash_hmac('sha256', $blockHash, $this->key);
    }

    public function verify(string $blockHash, string $signature): bool
    {
        // hash_equals compares in constant time (no timing leaks).
        return hash_equals($this->sign($blockHash), $signature);
    }
}
