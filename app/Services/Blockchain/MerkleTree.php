<?php

namespace App\Services\Blockchain;

use InvalidArgumentException;

/**
 * Merkle tree over ballot receipts.
 *
 * HOW IT WORKS (defense note):
 *
 *            root = H(H12 + H34)
 *           /                   \
 *     H12 = H(r1 + r2)     H34 = H(r3 + r4)
 *       /       \             /       \
 *      r1       r2           r3       r4      <- leaves = receipt hashes
 *
 * Every leaf affects the root. Change one ballot and its receipt changes,
 * so the root changes, so the block hash changes. That is how a single
 * 64-character root in the block header protects every ballot in the block.
 *
 * A "Merkle proof" is the list of sibling hashes from a leaf up to the root.
 * It proves one receipt is in the block without revealing any other ballot.
 *
 * Rules: an odd node at any level is paired with itself; one leaf is its
 * own root; an empty tree's root is SHA-256 of the empty string.
 */
final class MerkleTree
{
    /**
     * @param  list<string>  $leaves  hex SHA-256 hashes
     */
    public static function root(array $leaves): string
    {
        if ($leaves === []) {
            return hash('sha256', '');
        }

        $level = array_values($leaves);

        while (count($level) > 1) {
            $level = self::nextLevel($level);
        }

        return $level[0];
    }

    /**
     * Build the proof path for the leaf at $index.
     *
     * @param  list<string>  $leaves
     * @return list<array{position: 'left'|'right', hash: string}>
     */
    public static function proof(array $leaves, int $index): array
    {
        $level = array_values($leaves);

        if (! isset($level[$index])) {
            throw new InvalidArgumentException("Leaf index {$index} is out of range.");
        }

        $proof = [];

        while (count($level) > 1) {
            $isRightNode = $index % 2 === 1;
            $siblingIndex = $isRightNode ? $index - 1 : $index + 1;
            $sibling = $level[$siblingIndex] ?? $level[$index]; // odd node pairs with itself

            $proof[] = [
                'position' => $isRightNode ? 'left' : 'right',
                'hash' => $sibling,
            ];

            $level = self::nextLevel($level);
            $index = intdiv($index, 2);
        }

        return $proof;
    }

    /**
     * Re-walk a proof from leaf to root and compare with the expected root.
     *
     * @param  list<array{position: string, hash: string}>  $proof
     */
    public static function verify(string $leaf, array $proof, string $root): bool
    {
        $current = $leaf;

        foreach ($proof as $step) {
            $current = $step['position'] === 'left'
                ? self::hashPair($step['hash'], $current)
                : self::hashPair($current, $step['hash']);
        }

        return hash_equals($root, $current);
    }

    public static function hashPair(string $left, string $right): string
    {
        return hash('sha256', $left.$right);
    }

    /**
     * @param  list<string>  $level
     * @return list<string>
     */
    private static function nextLevel(array $level): array
    {
        $next = [];

        for ($i = 0, $n = count($level); $i < $n; $i += 2) {
            $left = $level[$i];
            $right = $level[$i + 1] ?? $left;
            $next[] = self::hashPair($left, $right);
        }

        return $next;
    }
}
