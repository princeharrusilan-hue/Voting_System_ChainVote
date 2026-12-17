<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use Illuminate\Console\Command;

class ChainValidate extends Command
{
    protected $signature = 'chain:validate {election : Election ID}';

    protected $description = 'Recompute every hash in an election chain and report the first tampered block';

    public function handle(Blockchain $chain): int
    {
        $election = Election::findOrFail($this->argument('election'));
        $result = $chain->validate($election);

        $this->table(['Block', 'Status'], collect($result->statuses)->map(fn ($s, $i) => ["#{$i}", strtoupper($s)])->values());

        if ($result->valid) {
            $this->info("Chain VALID: {$result->blockCount} blocks. Head {$result->headHash}");

            return self::SUCCESS;
        }

        $this->error("Chain TAMPERED at block #{$result->firstInvalidIndex}: {$result->reason}");

        return self::FAILURE;
    }
}
