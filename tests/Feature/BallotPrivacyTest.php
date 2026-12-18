<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\Block;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class BallotPrivacyTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_ballot_and_block_tables_have_no_identity_or_time_columns(): void
    {
        $this->assertSame([], array_intersect(Schema::getColumnListing('ballots'), ['user_id', 'student_id', 'created_at', 'updated_at']));
        $this->assertSame([], array_intersect(Schema::getColumnListing('blocks'), ['user_id', 'student_id']));
        $this->assertSame([], array_intersect(Schema::getColumnListing('election_voters'), ['voted_at', 'created_at', 'updated_at']));
    }

    public function test_stored_ballot_and_chain_contain_no_voter_data(): void
    {
        config(['blockchain.block_size' => 1, 'blockchain.min_batch' => 1]);
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election, attributes: ['name' => 'Very Unique Name', 'student_id' => '2023-98765', 'email' => 'unique.voter@example.test']);

        $this->voteThroughUi($voter, $election, $this->formSelections($election));

        $stored = Ballot::sole()->payload.Block::pluck('data')->implode('');
        foreach (['Very Unique Name', '2023-98765', 'unique.voter@example.test', 'user_id', 'student_id'] as $needle) {
            $this->assertStringNotContainsString($needle, $stored);
        }
        $this->assertSame(['election_id', 'salt', 'selections', 'v'], array_keys(json_decode(Ballot::sole()->payload, true)));
    }

    public function test_ballot_ids_are_random_v4_uuids(): void
    {
        $election = $this->activeElection();
        $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', Ballot::sole()->id);
    }

    public function test_voting_is_not_written_to_the_audit_log(): void
    {
        $election = $this->activeElection();
        $voter = $this->eligibleVoter($election);
        $this->voteThroughUi($voter, $election, $this->formSelections($election));

        $this->assertDatabaseMissing('audit_logs', ['user_id' => $voter->id]);
    }
}
