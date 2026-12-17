<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use Illuminate\Console\Command;

class ChainSeal extends Command
{
    protected $signature = 'chain:seal {election : Election ID} {--force : Seal even fewer ballots than the minimum batch}';

    protected $description = 'Seal pending ballots into new blocks';

    public function handle(Blockchain $chain): int
    {
        $election = Election::findOrFail($this->argument('election'));
        $pending = $chain->pendingCount($election);

        $blocks = $chain->seal($election, (bool) $this->option('force'));

        $this->info("{$pending} pending ballot(s); {$blocks} block(s) created.");

        return self::SUCCESS;
    }
}
