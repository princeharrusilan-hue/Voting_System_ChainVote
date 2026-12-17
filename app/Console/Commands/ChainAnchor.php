<?php

namespace App\Console\Commands;

use App\Models\ChainAnchor as Anchor;
use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use Illuminate\Console\Command;

/**
 * Prints the chain head so it can be published outside the system
 * (bulletin board, signed printout, public Git commit). If anyone later
 * rebuilds the chain, its head will no longer match the published value.
 */
class ChainAnchor extends Command
{
    protected $signature = 'chain:anchor {election : Election ID}';

    protected $description = 'Record and print the current chain head hash for external publication';

    public function handle(Blockchain $chain): int
    {
        $election = Election::findOrFail($this->argument('election'));
        $head = $chain->latestBlock($election);

        if (! $head) {
            $this->error('This election has no blocks yet.');

            return self::FAILURE;
        }

        Anchor::create([
            'election_id' => $election->id,
            'block_index' => $head->block_index,
            'head_hash' => $head->hash,
            'method' => 'manual',
        ]);

        $this->line("Election:   {$election->title}");
        $this->line("Block:      #{$head->block_index}");
        $this->line("Head hash:  {$head->hash}");
        $this->line('Recorded:   '.now()->toDateTimeString());

        return self::SUCCESS;
    }
}
