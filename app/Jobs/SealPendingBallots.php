<?php

namespace App\Jobs;

use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Seals pending ballots into a block when the batching rules say it is due.
 * With QUEUE_CONNECTION=sync this runs right after the vote is committed.
 */
class SealPendingBallots implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $electionId,
        public readonly bool $force = false,
    ) {}

    public function handle(Blockchain $chain): void
    {
        $election = Election::find($this->electionId);
        if (! $election) {
            return;
        }

        $this->force ? $chain->seal($election, force: true) : $chain->sealIfDue($election);
    }
}
