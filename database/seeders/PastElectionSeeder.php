<?php

namespace Database\Seeders;

use App\Enums\ElectionStatus;
use App\Models\Ballot;
use App\Models\ChainAnchor;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Services\Blockchain\Blockchain;
use App\Services\Voting\BallotFactory;
use Illuminate\Database\Seeder;

/**
 * A closed election with published results, so the results page and
 * charts can be demonstrated right away.
 */
class PastElectionSeeder extends Seeder
{
    public function run(): void
    {
        $election = Election::create([
            'title' => 'Student Council Special Election 2025',
            'description' => 'Special election to fill vacant council seats.',
            'start_at' => now()->subMonths(4)->setTime(8, 0),
            'end_at' => now()->subMonths(4)->addDays(2)->setTime(17, 0),
            'status' => ElectionStatus::Active, // closed below, after ballots are sealed
        ]);

        $auditor = $election->positions()->create(['title' => 'Auditor', 'sort_order' => 1]);
        $auditor->candidates()->createMany([
            ['ballot_number' => 1, 'name' => 'Rhea Navarro', 'course' => 'BSBA', 'year_level' => '3'],
            ['ballot_number' => 2, 'name' => 'Leo Castillo', 'course' => 'BSIT', 'year_level' => '3'],
        ]);
        $pro = $election->positions()->create(['title' => 'Public Relations Officer', 'sort_order' => 2]);
        $pro->candidates()->createMany([
            ['ballot_number' => 1, 'name' => 'Trisha Aquino', 'course' => 'BSHM', 'year_level' => '2'],
            ['ballot_number' => 2, 'name' => 'Nathan Ocampo', 'course' => 'BSEd', 'year_level' => '2'],
            ['ballot_number' => 3, 'name' => 'Sophia Valdez', 'course' => 'BSCS', 'year_level' => '2'],
        ]);

        $chain = app(Blockchain::class);
        $factory = app(BallotFactory::class);
        $chain->ensureGenesis($election);

        $weights = [
            $auditor->id => [$auditor->candidates[0]->id => 18, $auditor->candidates[1]->id => 11, 'abstain' => 3],
            $pro->id => [$pro->candidates[0]->id => 9, $pro->candidates[1]->id => 13, $pro->candidates[2]->id => 8, 'abstain' => 2],
        ];

        $voters = User::voters()->orderBy('id')->take(32)->get();
        foreach ($voters as $voter) {
            ElectionVoter::create(['election_id' => $election->id, 'user_id' => $voter->id, 'is_verified' => true, 'has_voted' => true]);
        }

        // Expand the weights into exact ballot lists, then shuffle.
        $columns = [];
        foreach ($weights as $positionId => $options) {
            $list = [];
            foreach ($options as $choice => $count) {
                array_push($list, ...array_fill(0, $count, $choice === 'abstain' ? null : $choice));
            }
            shuffle($list);
            $columns[$positionId] = $list;
        }

        for ($i = 0; $i < $voters->count(); $i++) {
            $selections = [];
            foreach ($columns as $positionId => $list) {
                $selections[$positionId] = $list[$i];
            }
            $made = $factory->make($election->id, $selections);
            Ballot::create(['election_id' => $election->id, 'receipt_hash' => $made['receipt'], 'payload' => $made['payload']]);
        }

        $chain->seal($election, force: true);
        $election->update(['status' => ElectionStatus::Closed]);

        $head = $chain->latestBlock($election);
        ChainAnchor::create(['election_id' => $election->id, 'block_index' => $head->block_index, 'head_hash' => $head->hash, 'method' => 'close']);
    }
}
