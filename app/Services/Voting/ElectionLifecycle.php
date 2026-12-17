<?php

namespace App\Services\Voting;

use App\Enums\ElectionStatus;
use App\Models\ChainAnchor;
use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Status transitions: draft -> active -> closed.
 */
class ElectionLifecycle
{
    public function __construct(
        private readonly Blockchain $chain,
    ) {}

    /** Public notices list open elections first, then the next scheduled openings. */
    public function bulletin(): Collection
    {
        $active = Election::real()->where('status', ElectionStatus::Active)
            ->orderBy('end_at')->orderBy('id')->get()
            ->reject(fn (Election $election) => $this->closeIfExpired($election));

        [$open, $upcoming] = $active->partition(fn (Election $election) => $election->isOpen());

        return $open->concat($upcoming->sortBy('start_at'))->values();
    }

    /**
     * Activation checks the ballot is complete and creates the genesis block.
     */
    public function activate(Election $election): void
    {
        if (! $election->isDraft()) {
            throw ValidationException::withMessages(['status' => 'Only draft elections can be activated.']);
        }

        $positions = $election->positions()->withCount('candidates')->get();
        if ($positions->isEmpty()) {
            throw ValidationException::withMessages(['status' => 'Add at least one position before activating.']);
        }
        if ($positions->contains(fn ($p) => $p->candidates_count === 0)) {
            throw ValidationException::withMessages(['status' => 'Every position needs at least one candidate.']);
        }
        if ($election->end_at->lte($election->start_at) || $election->end_at->isPast()) {
            throw ValidationException::withMessages(['status' => 'Set a schedule that ends in the future before activating.']);
        }

        $election->update(['status' => ElectionStatus::Active]);
        $this->chain->ensureGenesis($election);
    }

    /**
     * Closing seals every remaining ballot and records an anchor of the
     * final chain head (to be printed / published outside the system).
     */
    public function close(Election $election, ?int $userId = null): void
    {
        if (! $election->isActive()) {
            throw ValidationException::withMessages(['status' => 'Only active elections can be closed.']);
        }

        $election->update(['status' => ElectionStatus::Closed, 'live_results' => false]);
        $this->chain->seal($election, force: true);

        $head = $this->chain->latestBlock($election);
        if ($head) {
            ChainAnchor::create([
                'election_id' => $election->id,
                'block_index' => $head->block_index,
                'head_hash' => $head->hash,
                'method' => 'close',
                'exported_by' => $userId,
            ]);
        }
    }

    /**
     * Close an active election whose end time has passed. Called by the
     * scheduler and, as a safety net, when results or dashboards load
     * (so it still works on XAMPP without a running scheduler).
     */
    public function closeIfExpired(Election $election): bool
    {
        if ($election->isActive() && $election->isPastEnd()) {
            $this->close($election);

            return true;
        }

        return false;
    }
}
