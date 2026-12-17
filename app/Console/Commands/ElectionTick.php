<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Services\Blockchain\Blockchain;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Console\Command;

/**
 * Runs every minute from the scheduler:
 *  - closes active elections whose end time has passed (and seals the rest)
 *  - seals batches that have waited longer than the seal interval
 */
class ElectionTick extends Command
{
    protected $signature = 'election:tick';

    protected $description = 'Close expired elections and seal due ballot batches';

    public function handle(ElectionLifecycle $lifecycle, Blockchain $chain): int
    {
        Election::where('status', 'active')->real()->each(function (Election $election) use ($lifecycle, $chain) {
            if ($lifecycle->closeIfExpired($election)) {
                $this->info("Closed: {$election->title}");

                return;
            }

            $sealed = $chain->sealIfDue($election);
            if ($sealed > 0) {
                $this->info("Sealed {$sealed} block(s) for {$election->title}");
            }
        });

        return self::SUCCESS;
    }
}
