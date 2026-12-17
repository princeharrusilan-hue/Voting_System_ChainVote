<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (strlen((string) config('blockchain.signing_key')) < 32) {
            throw new RuntimeException('Set BLOCKCHAIN_SIGNING_KEY first: php artisan chain:key');
        }

        $this->call([
            UserSeeder::class,
            ElectionSeeder::class,
            PastElectionSeeder::class,
            FaqSeeder::class,
            WhitelistSeeder::class,
            DemoChainSeeder::class,
        ]);
    }
}
