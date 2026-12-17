<?php

namespace App\Services\Blockchain;

use App\Enums\ElectionStatus;
use App\Models\Ballot;
use App\Models\Block as BlockModel;
use App\Models\Election;
use App\Services\Voting\BallotFactory;
use Illuminate\Support\Facades\DB;

/**
 * Creates (or recreates) the sandbox election used by the tamper demo.
 * It has synthetic anonymous ballots and no voters, so editing it during a
 * defense can never affect a real election.
 */
class DemoChainBuilder
{
    public const TITLE = 'Tamper Demo Sandbox';

    public function __construct(
        private readonly Blockchain $chain,
        private readonly BallotFactory $factory,
    ) {}

    public function rebuild(int $ballots = 25, int $perBlock = 5): Election
    {
        return DB::transaction(function () use ($ballots, $perBlock) {
            $election = Election::where('is_demo', true)->first();

            if ($election) {
                Ballot::where('election_id', $election->id)->delete();
                BlockModel::where('election_id', $election->id)->delete();
            } else {
                $election = Election::create([
                    'title' => self::TITLE,
                    'description' => 'Synthetic ballots for demonstrating tamper detection. Not a real election.',
                    'start_at' => now()->subDays(2),
                    'end_at' => now()->subDay(),
                    'status' => ElectionStatus::Closed,
                    'is_demo' => true,
                ]);

                $president = $election->positions()->create(['title' => 'President', 'sort_order' => 1]);
                $president->candidates()->createMany([
                    ['ballot_number' => 1, 'name' => 'Candidate A', 'course' => 'BSIT', 'year_level' => '4'],
                    ['ballot_number' => 2, 'name' => 'Candidate B', 'course' => 'BSCS', 'year_level' => '4'],
                ]);
                $vice = $election->positions()->create(['title' => 'Vice President', 'sort_order' => 2]);
                $vice->candidates()->createMany([
                    ['ballot_number' => 1, 'name' => 'Candidate C', 'course' => 'BSEd', 'year_level' => '3'],
                    ['ballot_number' => 2, 'name' => 'Candidate D', 'course' => 'BSBA', 'year_level' => '3'],
                ]);
            }

            $election->load('positions.candidates');
            $this->chain->ensureGenesis($election);

            $sealed = 0;
            while ($sealed < $ballots) {
                $batch = min($perBlock, $ballots - $sealed);
                for ($i = 0; $i < $batch; $i++) {
                    $selections = [];
                    foreach ($election->positions as $position) {
                        $selections[$position->id] = random_int(1, 10) === 1 ? null : $position->candidates->random()->id;
                    }
                    $made = $this->factory->make($election->id, $selections);
                    Ballot::create(['election_id' => $election->id, 'receipt_hash' => $made['receipt'], 'payload' => $made['payload']]);
                }
                $this->chain->seal($election, force: true);
                $sealed += $batch;
            }

            return $election;
        });
    }
}
