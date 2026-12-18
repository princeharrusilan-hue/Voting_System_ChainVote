<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\User;
use App\Services\Blockchain\Blockchain;
use App\Services\Blockchain\CanonicalJson;
use App\Services\Blockchain\DemoChainBuilder;
use App\Services\Voting\TallyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class TamperDetectionTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    private function sealedElection()
    {
        config(['blockchain.block_size' => 2, 'blockchain.min_batch' => 2]);
        $election = $this->activeElection();
        foreach (range(1, 6) as $i) {
            $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        }

        return $election; // genesis + 3 blocks of 2
    }

    public function test_untouched_chain_validates(): void
    {
        $election = $this->sealedElection();
        $result = app(Blockchain::class)->validate($election);

        $this->assertTrue($result->valid);
        $this->assertSame(4, $result->blockCount);
    }

    public function test_editing_a_vote_in_the_database_is_detected(): void
    {
        $election = $this->sealedElection();
        $block = Block::where('election_id', $election->id)->where('block_index', 2)->sole();

        $entries = CanonicalJson::decode($block->data);
        $other = $election->positions->first()->candidates->last()->id;
        $entries[0]['ballot']['selections'][0]['candidate_id'] = $other;
        Block::whereKey($block->id)->update(['data' => CanonicalJson::encode($entries)]);

        $result = app(Blockchain::class)->validate($election);

        $this->assertFalse($result->valid);
        $this->assertSame(2, $result->firstInvalidIndex);
        $this->assertSame('untrusted', $result->statusOf(3));
    }

    public function test_tally_is_withheld_when_chain_is_tampered(): void
    {
        $election = $this->sealedElection();
        Block::where('election_id', $election->id)->where('block_index', 1)->increment('nonce');

        $tally = app(TallyService::class)->tally($election);

        $this->assertTrue($tally['withheld']);
        $this->assertSame(0, $tally['ballots_counted']);
    }

    public function test_tally_counts_from_the_chain(): void
    {
        $election = $this->sealedElection();
        $tally = app(TallyService::class)->tally($election);
        $first = $tally['positions'][0]['candidates'][0];

        $this->assertFalse($tally['withheld']);
        $this->assertSame(6, $tally['ballots_counted']);
        $this->assertSame(6, $first['votes']);
    }

    public function test_validate_button_reports_tampering_and_is_audited(): void
    {
        $election = $this->sealedElection();
        Block::where('election_id', $election->id)->where('block_index', 3)->update(['signature' => str_repeat('0', 64)]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from(route('admin.chain.index', $election))
            ->post(route('admin.chain.validate', $election))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('audit_logs', ['action' => 'chain.validated', 'subject_id' => $election->id]);
        $this->actingAs($admin)->get(route('admin.chain.index', $election))->assertOk()->assertSee('Tampered at block #3');
    }

    public function test_tamper_demo_detects_both_attacks_and_restores(): void
    {
        $demo = app(DemoChainBuilder::class)->rebuild(ballots: 10, perBlock: 5);
        $admin = User::factory()->admin()->create();
        $chain = app(Blockchain::class);
        $target = Block::where('election_id', $demo->id)->where('block_index', 1)->sole();

        $this->actingAs($admin)->post(route('admin.tamper.block', $target), ['mode' => 'edit'])->assertRedirect();
        $this->assertSame(1, $chain->validate($demo)->firstInvalidIndex);

        $this->actingAs($admin)->post(route('admin.tamper.block', $target), ['mode' => 'remine'])->assertRedirect();
        $result = $chain->validate($demo);
        $this->assertStringContainsString('Invalid authority signature', $result->reason);

        $this->actingAs($admin)->post(route('admin.tamper.restore'))->assertRedirect();
        $this->assertTrue($chain->validate($demo)->valid);
    }

    public function test_tamper_demo_refuses_real_elections(): void
    {
        $election = $this->sealedElection();
        $admin = User::factory()->admin()->create();
        $block = Block::where('election_id', $election->id)->where('block_index', 1)->sole();

        $this->actingAs($admin)->post(route('admin.tamper.block', $block), ['mode' => 'edit'])->assertForbidden();
        $this->assertTrue(app(Blockchain::class)->validate($election)->valid);
    }
}
