<?php

namespace Tests\Unit\Blockchain;

use App\Services\Blockchain\Block;
use App\Services\Blockchain\BlockBuilder;
use App\Services\Blockchain\BlockSigner;
use App\Services\Blockchain\CanonicalJson;
use App\Services\Blockchain\ChainValidator;
use App\Services\Blockchain\MerkleTree;
use App\Services\Blockchain\ProofOfWork;
use App\Services\Voting\BallotFactory;
use PHPUnit\Framework\TestCase;

/**
 * Builds a small in-memory chain and attacks it in different ways.
 */
class ChainValidatorTest extends TestCase
{
    private const KEY = 'unit-test-signing-key-0123456789abcdef';

    private const DIFFICULTY = 2;

    private BlockBuilder $builder;

    private ChainValidator $validator;

    protected function setUp(): void
    {
        $signer = new BlockSigner(self::KEY);
        $this->builder = new BlockBuilder(new ProofOfWork, $signer);
        $this->validator = new ChainValidator($signer);
    }

    /**
     * Genesis + 3 blocks of 4 ballots each.
     *
     * @return list<Block>
     */
    private function chain(): array
    {
        $factory = new BallotFactory;
        $blocks = [$this->builder->genesis(1, 1_700_000_000_000, self::DIFFICULTY)];

        for ($b = 1; $b <= 3; $b++) {
            $entries = [];
            for ($i = 0; $i < 4; $i++) {
                $made = $factory->make(1, [1 => random_int(1, 3), 2 => null]);
                $entries[] = ['receipt' => $made['receipt'], 'ballot' => $made['ballot']];
            }
            $blocks[] = $this->builder->next(end($blocks), $entries, 1_700_000_000_000 + $b * 60_000, self::DIFFICULTY);
        }

        return $blocks;
    }

    /** Clone a block with some fields replaced (simulates editing the DB row). */
    private function with(Block $block, array $changes): Block
    {
        $fields = [
            'electionId' => $block->electionId,
            'index' => $block->index,
            'timestamp' => $block->timestamp,
            'previousHash' => $block->previousHash,
            'merkleRoot' => $block->merkleRoot,
            'difficulty' => $block->difficulty,
            'nonce' => $block->nonce,
            'hash' => $block->hash,
            'signature' => $block->signature,
            'data' => $block->data,
            'ballotCount' => $block->ballotCount,
        ];

        return new Block(...array_merge($fields, $changes));
    }

    private function changeFirstVote(Block $block): string
    {
        $entries = $block->entries();
        $entries[0]['ballot']['selections'][0]['candidate_id'] = 99;

        return CanonicalJson::encode($entries);
    }

    public function test_untouched_chain_is_valid(): void
    {
        $result = $this->validator->validate($this->chain(), 1);

        $this->assertTrue($result->valid);
        $this->assertSame(4, $result->blockCount);
        $this->assertNull($result->firstInvalidIndex);
    }

    public function test_every_block_meets_difficulty_and_links_to_previous(): void
    {
        $chain = $this->chain();

        $this->assertSame(Block::GENESIS_PREVIOUS_HASH, $chain[0]->previousHash);
        foreach ($chain as $i => $block) {
            $this->assertStringStartsWith('00', $block->hash);
            if ($i > 0) {
                $this->assertSame($chain[$i - 1]->hash, $block->previousHash);
            }
        }
    }

    public function test_ballots_in_a_block_are_ordered_by_receipt(): void
    {
        $receipts = $this->chain()[1]->receipts();
        $sorted = $receipts;
        sort($sorted, SORT_STRING);

        $this->assertSame($sorted, $receipts);
    }

    public function test_editing_a_vote_is_detected_at_that_block(): void
    {
        $chain = $this->chain();
        $chain[2] = $this->with($chain[2], ['data' => $this->changeFirstVote($chain[2])]);

        $result = $this->validator->validate($chain, 1);

        $this->assertFalse($result->valid);
        $this->assertSame(2, $result->firstInvalidIndex);
        $this->assertStringContainsString('no longer matches its receipt', $result->reason);
        $this->assertSame('valid', $result->statusOf(1));
        $this->assertSame('tampered', $result->statusOf(2));
        $this->assertSame('untrusted', $result->statusOf(3));
    }

    public function test_replacing_a_ballot_and_its_receipt_breaks_the_merkle_root(): void
    {
        $chain = $this->chain();
        $entries = $chain[1]->entries();
        $entries[0]['ballot']['selections'][0]['candidate_id'] = 99;
        $entries[0]['receipt'] = BallotFactory::receiptFor($entries[0]['ballot']);
        $chain[1] = $this->with($chain[1], ['data' => CanonicalJson::encode($entries)]);

        $result = $this->validator->validate($chain, 1);

        $this->assertSame(1, $result->firstInvalidIndex);
        $this->assertStringContainsString('Merkle root mismatch', $result->reason);
    }

    public function test_attacker_who_remines_but_lacks_the_key_is_detected(): void
    {
        $chain = $this->chain();
        $target = $chain[3];

        // Attacker rewrites the vote, fixes the receipt and Merkle root, and re-mines.
        $entries = $target->entries();
        $entries[0]['ballot']['selections'][0]['candidate_id'] = 99;
        $entries[0]['receipt'] = BallotFactory::receiptFor($entries[0]['ballot']);
        $root = MerkleTree::root(array_column($entries, 'receipt'));
        $mined = (new ProofOfWork)->mine(
            fn ($n) => Block::hashHeader(1, 3, $target->timestamp, $target->previousHash, $root, self::DIFFICULTY, $n),
            self::DIFFICULTY,
        );
        $forgedSignature = (new BlockSigner('attacker-guess-attacker-guess-0000000'))->sign($mined['hash']);

        $chain[3] = $this->with($target, [
            'data' => CanonicalJson::encode($entries),
            'merkleRoot' => $root,
            'nonce' => $mined['nonce'],
            'hash' => $mined['hash'],
            'signature' => $forgedSignature,
        ]);

        $result = $this->validator->validate($chain, 1);

        $this->assertSame(3, $result->firstInvalidIndex);
        $this->assertStringContainsString('Invalid authority signature', $result->reason);
    }

    public function test_editing_a_header_field_is_detected(): void
    {
        $chain = $this->chain();
        $chain[1] = $this->with($chain[1], ['timestamp' => $chain[1]->timestamp + 1]);

        $result = $this->validator->validate($chain, 1);

        $this->assertSame(1, $result->firstInvalidIndex);
        $this->assertStringContainsString('Hash mismatch', $result->reason);
    }

    public function test_deleting_a_block_is_detected(): void
    {
        $chain = $this->chain();
        unset($chain[2]);

        $result = $this->validator->validate(array_values($chain), 1);

        $this->assertSame(3, $result->firstInvalidIndex);
        $this->assertStringContainsString('expected 2', $result->reason);
    }

    public function test_broken_link_is_detected(): void
    {
        $chain = $this->chain();
        $chain[2] = $this->with($chain[2], ['previousHash' => str_repeat('a', 64)]);

        $result = $this->validator->validate($chain, 1);

        $this->assertSame(2, $result->firstInvalidIndex);
        $this->assertStringContainsString('Broken link', $result->reason);
    }

    public function test_empty_chain_is_invalid(): void
    {
        $result = $this->validator->validate([], 1);

        $this->assertFalse($result->valid);
        $this->assertSame(0, $result->blockCount);
    }
}
