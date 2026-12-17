<?php

namespace Tests\Unit\Voting;

use App\Services\Voting\BallotFactory;
use PHPUnit\Framework\TestCase;

class BallotFactoryTest extends TestCase
{
    public function test_ballot_contains_no_identity_fields(): void
    {
        $made = (new BallotFactory)->make(1, [2 => 7, 1 => null]);

        $this->assertSame(['election_id', 'salt', 'selections', 'v'], array_keys($made['ballot']));
        $this->assertDoesNotMatchRegularExpression('/user|student|email|name|ip|time/i', $made['payload']);
    }

    public function test_selections_are_sorted_and_abstain_is_null(): void
    {
        $made = (new BallotFactory)->make(1, [2 => 7, 1 => null]);

        $this->assertSame([
            ['position_id' => 1, 'candidate_id' => null],
            ['position_id' => 2, 'candidate_id' => 7],
        ], $made['ballot']['selections']);
    }

    public function test_receipt_is_sha256_of_payload(): void
    {
        $made = (new BallotFactory)->make(1, [1 => 3]);

        $this->assertSame(hash('sha256', $made['payload']), $made['receipt']);
        $this->assertSame($made['receipt'], BallotFactory::receiptFor($made['ballot']));
    }

    public function test_identical_choices_give_different_receipts_because_of_salt(): void
    {
        $factory = new BallotFactory;

        $this->assertNotSame(
            $factory->make(1, [1 => 3])['receipt'],
            $factory->make(1, [1 => 3])['receipt'],
        );
    }

    public function test_multi_winner_position_stores_one_row_per_candidate(): void
    {
        $made = (new BallotFactory)->make(1, [3 => [11, 9, 9], 1 => 5, 2 => []]);

        $this->assertSame([
            ['position_id' => 1, 'candidate_id' => 5],
            ['position_id' => 2, 'candidate_id' => null],
            ['position_id' => 3, 'candidate_id' => 9],
            ['position_id' => 3, 'candidate_id' => 11],
        ], $made['ballot']['selections']);
    }

    public function test_choice_order_does_not_change_the_selections(): void
    {
        $factory = new BallotFactory;

        $this->assertSame(
            $factory->make(1, [3 => [11, 9]])['ballot']['selections'],
            $factory->make(1, [3 => [9, 11]])['ballot']['selections'],
        );
    }
}
