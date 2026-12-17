<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * php artisan chain:key
 * Generates BLOCKCHAIN_SIGNING_KEY and writes it to .env.
 */
class ChainKey extends Command
{
    protected $signature = 'chain:key {--show : Print the key instead of writing .env} {--force : Replace an existing key}';

    protected $description = 'Generate the HMAC signing key used to seal blocks';

    public function handle(): int
    {
        $key = bin2hex(random_bytes(32));

        if ($this->option('show')) {
            $this->line($key);

            return self::SUCCESS;
        }

        $path = base_path('.env');
        if (! is_file($path)) {
            $this->error('.env not found. Copy .env.example to .env first.');

            return self::FAILURE;
        }

        $env = file_get_contents($path);
        $hasKey = preg_match('/^BLOCKCHAIN_SIGNING_KEY=(.+)$/m', $env, $m) && trim($m[1]) !== '';

        if ($hasKey && ! $this->option('force')) {
            $this->warn('A signing key already exists. Replacing it makes every existing block fail validation.');
            $this->line('Use --force only on a fresh database.');

            return self::FAILURE;
        }

        $env = preg_match('/^BLOCKCHAIN_SIGNING_KEY=.*$/m', $env)
            ? preg_replace('/^BLOCKCHAIN_SIGNING_KEY=.*$/m', 'BLOCKCHAIN_SIGNING_KEY='.$key, $env)
            : rtrim($env).PHP_EOL.'BLOCKCHAIN_SIGNING_KEY='.$key.PHP_EOL;

        file_put_contents($path, $env);
        $this->info('Signing key written to .env. Keep it secret and back it up.');

        return self::SUCCESS;
    }
}
