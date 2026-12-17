<?php

namespace App\Services\Voting;

use App\Services\Blockchain\CanonicalJson;

/**
 * Builds the anonymous ballot and its receipt.
 *
 * Ballot payload (what goes on the chain):
 *
 *   {"election_id":1,"salt":"<32 hex>","selections":[
 *       {"candidate_id":5,"position_id":1},
 *       {"candidate_id":9,"position_id":3},{"candidate_id":11,"position_id":3},   <- multi-winner position
 *       {"candidate_id":null,"position_id":4}                                   <- abstained
 *   ],"v":1}
 *
 * - No user id, student id, name, IP address or timestamp.
 * - One row per chosen candidate. A multi-winner position (e.g. Senator)
 *   simply has several rows. candidate_id null means the voter abstained.
 *
 * Receipt = SHA-256 of the canonical payload.
 *
 * WHY THE SALT (defense note): an election has only a few possible ballots.
 * Without a random salt, anyone could hash every possible combination and
 * look up which one matches a receipt, revealing how that voter voted.
 * 16 random bytes make that guessing impossible.
 */
final class BallotFactory
{
    public const VERSION = 1;

    /**
     * @param  array<int|string, int|null|list<int>>  $selections
     *         position_id => candidate_id, list of candidate_ids, or null/[] (abstain)
     * @return array{receipt: string, ballot: array, payload: string}
     */
    public function make(int $electionId, array $selections): array
    {
        $rows = [];
        foreach ($selections as $positionId => $choice) {
            $candidates = is_array($choice) ? $choice : ($choice === null ? [] : [$choice]);
            $candidates = array_values(array_unique(array_map('intval', $candidates)));

            if ($candidates === []) {
                $rows[] = ['position_id' => (int) $positionId, 'candidate_id' => null];

                continue;
            }

            foreach ($candidates as $candidateId) {
                $rows[] = ['position_id' => (int) $positionId, 'candidate_id' => $candidateId];
            }
        }

        // Deterministic order: by position, then candidate (abstain rows have no candidate).
        usort($rows, fn (array $a, array $b) => [$a['position_id'], $a['candidate_id'] ?? 0] <=> [$b['position_id'], $b['candidate_id'] ?? 0]);

        $ballot = [
            'election_id' => $electionId,
            'salt' => bin2hex(random_bytes(16)),
            'selections' => $rows,
            'v' => self::VERSION,
        ];

        $payload = CanonicalJson::encode($ballot);

        return [
            'receipt' => hash('sha256', $payload),
            'ballot' => $ballot,
            'payload' => $payload,
        ];
    }

    public static function receiptFor(array $ballot): string
    {
        return hash('sha256', CanonicalJson::encode($ballot));
    }
}
