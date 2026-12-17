<?php

namespace Tests\Unit\Blockchain;

use App\Services\Blockchain\MerkleTree;
use PHPUnit\Framework\TestCase;

class MerkleTreeTest extends TestCase
{
    private function leaves(int $n): array
    {
        return array_map(fn ($i) => hash('sha256', "ballot-{$i}"), range(1, $n));
    }

    public function test_empty_tree_root_is_hash_of_empty_string(): void
    {
        $this->assertSame(hash('sha256', ''), MerkleTree::root([]));
    }

    public function test_single_leaf_is_its_own_root(): void
    {
        $leaf = hash('sha256', 'only');
        $this->assertSame($leaf, MerkleTree::root([$leaf]));
    }

    public function test_root_matches_manual_calculation_for_three_leaves(): void
    {
        [$a, $b, $c] = $this->leaves(3);
        $expected = MerkleTree::hashPair(MerkleTree::hashPair($a, $b), MerkleTree::hashPair($c, $c));

        $this->assertSame($expected, MerkleTree::root([$a, $b, $c]));
    }

    public function test_changing_any_leaf_changes_the_root(): void
    {
        $leaves = $this->leaves(7);
        $root = MerkleTree::root($leaves);

        foreach (array_keys($leaves) as $i) {
            $changed = $leaves;
            $changed[$i] = hash('sha256', 'tampered');
            $this->assertNotSame($root, MerkleTree::root($changed), "Leaf {$i} did not affect the root");
        }
    }

    public function test_every_proof_verifies_for_odd_and_even_sizes(): void
    {
        foreach ([1, 2, 5, 8, 11] as $size) {
            $leaves = $this->leaves($size);
            $root = MerkleTree::root($leaves);

            foreach ($leaves as $i => $leaf) {
                $this->assertTrue(MerkleTree::verify($leaf, MerkleTree::proof($leaves, $i), $root), "size {$size}, leaf {$i}");
            }
        }
    }

    public function test_proof_fails_for_a_leaf_not_in_the_tree(): void
    {
        $leaves = $this->leaves(4);
        $proof = MerkleTree::proof($leaves, 1);

        $this->assertFalse(MerkleTree::verify(hash('sha256', 'stranger'), $proof, MerkleTree::root($leaves)));
    }
}
