<?php

namespace App\Services\Voting;

use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use App\Services\Blockchain\ChainValidationResult;

/**
 * Counts votes by reading the blockchain, never a separate mutable table.
 *
 * Steps (defense note):
 *  1. Validate the whole chain. If any block fails, results are withheld:
 *     a tampered chain must not produce official numbers.
 *  2. Read every ballot from every block's data.
 *  3. For each position, count each chosen candidate once (a multi-winner
 *     position such as Senator can have several per ballot) or one
 *     abstention. A position on a ballot that breaks the rules (more choices
 *     than seats, a repeated candidate, or abstain mixed with choices) is
 *     counted as invalid for that position, never partly.
 *  4. The top `seats` candidates by votes are elected; a tie at the last
 *     seat is flagged for COMELEC instead of being decided silently.
 */
class TallyService
{
    public function __construct(
        private readonly Blockchain $chain,
    ) {}

    /**
     * @return array{
     *   integrity: ChainValidationResult,
     *   withheld: bool,
     *   ballots_counted: int,
     *   pending: int,
     *   positions: list<array{id:int,title:string,seats:int,ballots:int,abstain:int,invalid:int,total_votes:int,tie:bool,
     *     candidates:list<array{id:int,name:string,ballot_number:int,party_list:?string,course:?string,votes:int,percent:float,photo:?string,elected:bool,tied:bool}>}>
     * }
     */
    public function tally(Election $election): array
    {
        // Count the same block snapshot that passed validation, even while voting continues.
        $blocks = $this->chain->chainBlocks($election);
        $integrity = $this->chain->validate($election, $blocks);
        $pending = $this->chain->pendingCount($election);

        $positions = $election->positions()->with('candidates')->get();

        $votes = $abstain = $invalid = $ballotsPerPosition = [];
        foreach ($positions as $position) {
            $abstain[$position->id] = $invalid[$position->id] = $ballotsPerPosition[$position->id] = 0;
            foreach ($position->candidates as $candidate) {
                $votes[$position->id][$candidate->id] = 0;
            }
        }
        $seats = $positions->pluck('seats', 'id')->all();

        $ballots = 0;

        if ($integrity->valid) {
            foreach ($blocks as $block) {
                foreach ($block->entries() as $entry) {
                    $ballots++;

                    // Group this ballot's rows by position.
                    $byPosition = [];
                    foreach ($entry['ballot']['selections'] ?? [] as $row) {
                        $byPosition[(int) ($row['position_id'] ?? 0)][] = $row['candidate_id'] ?? null;
                    }

                    foreach ($byPosition as $positionId => $choices) {
                        if (! array_key_exists($positionId, $abstain)) {
                            continue; // position not in this election
                        }
                        $ballotsPerPosition[$positionId]++;

                        $hasAbstain = in_array(null, $choices, true);
                        $candidates = array_filter($choices, fn ($c) => $c !== null);

                        if ($hasAbstain && count($choices) === 1) {
                            $abstain[$positionId]++;

                            continue;
                        }

                        $unique = array_unique(array_map('intval', $candidates));
                        $valid = ! $hasAbstain
                            && count($unique) === count($candidates)
                            && count($candidates) <= $seats[$positionId]
                            && array_diff($unique, array_keys($votes[$positionId] ?? [])) === [];

                        if (! $valid) {
                            $invalid[$positionId]++;

                            continue;
                        }

                        foreach ($unique as $candidateId) {
                            $votes[$positionId][$candidateId]++;
                        }
                    }
                }
            }
        }

        $result = [];
        foreach ($positions as $position) {
            $counts = $votes[$position->id] ?? [];
            $ballotsHere = $ballotsPerPosition[$position->id];

            // Winners: top `seats` by votes (only candidates with at least one vote).
            arsort($counts);
            $ranked = array_keys($counts);
            $cutoff = $ranked[$position->seats - 1] ?? null;
            $cutoffVotes = $cutoff !== null ? $counts[$cutoff] : null;
            $tieAtCutoff = $cutoffVotes !== null && $cutoffVotes > 0
                && count(array_filter($counts, fn ($v) => $v === $cutoffVotes)) > 1
                && count(array_filter($counts, fn ($v) => $v >= $cutoffVotes)) > $position->seats;

            $elected = [];
            foreach (array_slice($ranked, 0, $position->seats) as $id) {
                if ($counts[$id] > 0 && ! ($tieAtCutoff && $counts[$id] === $cutoffVotes)) {
                    $elected[] = $id;
                }
            }

            $result[] = [
                'id' => $position->id,
                'title' => $position->title,
                'seats' => $position->seats,
                'ballots' => $ballotsHere,
                'abstain' => $abstain[$position->id],
                'invalid' => $invalid[$position->id],
                'total_votes' => array_sum($counts),
                'tie' => $tieAtCutoff,
                'candidates' => $position->candidates->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'ballot_number' => $c->ballot_number,
                    'party_list' => $c->party_list,
                    'course' => trim(($c->course ?? '').' '.($c->year_level ?? '')) ?: null,
                    'votes' => $votes[$position->id][$c->id] ?? 0,
                    // Share of ballots that chose this candidate (works for multi-winner too).
                    'percent' => $ballotsHere > 0 ? round(($votes[$position->id][$c->id] ?? 0) / $ballotsHere * 100, 1) : 0.0,
                    'photo' => $c->photoUrl(),
                    'elected' => in_array($c->id, $elected, true),
                    'tied' => $tieAtCutoff && ($votes[$position->id][$c->id] ?? 0) === $cutoffVotes,
                ])->values()->all(),
            ];
        }

        return [
            'integrity' => $integrity,
            'withheld' => ! $integrity->valid,
            'ballots_counted' => $ballots,
            'pending' => $pending,
            'positions' => $result,
        ];
    }
}
