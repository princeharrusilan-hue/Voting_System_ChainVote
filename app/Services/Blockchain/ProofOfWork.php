<?php

namespace App\Services\Blockchain;

use RuntimeException;

/**
 * Lightweight proof-of-work ("mining").
 *
 * HOW IT WORKS (defense note):
 * The block header contains a number called the nonce. Mining means trying
 * nonce = 0, 1, 2, ... until SHA-256(header) starts with `difficulty` zeros.
 *
 *   difficulty 4  ->  hash must look like 0000a91f...
 *
 * Because SHA-256 output is unpredictable, the only way to find such a nonce
 * is trial and error: about 16^difficulty attempts on average. Checking the
 * answer, however, takes one hash. So work is expensive to do and cheap to
 * verify.
 *
 * WHY IT MATTERS HERE: if someone edits an old block, its hash changes and
 * no longer starts with zeros. To hide the edit they must re-mine that block
 * and every block after it. In ChainVote that alone is not enough to stop a
 * determined attacker on one server, which is why blocks are ALSO signed
 * (see BlockSigner). PoW mainly makes tampering costly and demonstrable.
 */
final class ProofOfWork
{
    public function __construct(
        private readonly int $maxAttempts = 50_000_000,
    ) {}

    /**
     * Find a nonce whose hash meets the difficulty.
     *
     * @param  callable(int $nonce): string  $hashForNonce  returns the header hash for a nonce
     * @return array{nonce: int, hash: string}
     */
    public function mine(callable $hashForNonce, int $difficulty): array
    {
        for ($nonce = 0; $nonce < $this->maxAttempts; $nonce++) {
            $hash = $hashForNonce($nonce);

            if (self::meetsDifficulty($hash, $difficulty)) {
                return ['nonce' => $nonce, 'hash' => $hash];
            }
        }

        throw new RuntimeException("Mining gave up after {$this->maxAttempts} attempts. Lower BLOCKCHAIN_DIFFICULTY.");
    }

    public static function meetsDifficulty(string $hash, int $difficulty): bool
    {
        return $difficulty <= 0 || str_starts_with($hash, str_repeat('0', $difficulty));
    }
}
