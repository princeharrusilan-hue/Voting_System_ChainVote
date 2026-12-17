<?php

namespace Database\Seeders;

use App\Services\Blockchain\DemoChainBuilder;
use Illuminate\Database\Seeder;

class DemoChainSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoChainBuilder::class)->rebuild();
    }
}
