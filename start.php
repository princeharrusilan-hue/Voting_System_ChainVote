<?php

// Double-click Start-ChainVote.bat, or use an absolute PHP path to run this script.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(__DIR__);

function failLaunch(string $message): void
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

function runPhp(array $args, string $directory): int
{
    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, ...$args], [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes,
        $directory, null, ['bypass_shell' => true]
    );
    return is_resource($process) ? proc_close($process) : 1;
}

if (PHP_VERSION_ID < 80200) {
    failLaunch('ChainVote requires PHP 8.2 or newer. Current PHP: '.PHP_VERSION);
}
if (!is_file(__DIR__.'/vendor/autoload.php')) {
    failLaunch('Extract the complete ZIP, including the vendor folder.');
}

// Enable bundled XAMPP extensions for these two PHP processes only.
$flags = [];
foreach (['pdo_sqlite', 'mbstring', 'openssl', 'fileinfo', 'dom', 'xml', 'session', 'ctype', 'tokenizer'] as $extension) {
    if (extension_loaded($extension)) {
        continue;
    }
    $dll = dirname(PHP_BINARY).'/ext/php_'.$extension.'.dll';
    if (PHP_OS_FAMILY !== 'Windows' || !is_file($dll)) {
        failLaunch("Enable the {$extension} extension in your PHP configuration and try again.");
    }
    array_push($flags, '-d', 'extension='.$dll);
}

if (in_array('--initialize', $argv, true)) {
    if ($flags) {
        failLaunch('PHP could not load a required extension. Check the PHP startup message above.');
    }
    $lock = fopen(__DIR__.'/storage/framework/demo-start.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        failLaunch('The extracted folder must be writable.');
    }
    $db = __DIR__.'/database/database.sqlite';
    if (!is_file('.env')) {
        if (is_file($db) && filesize($db) > 0) {
            failLaunch('This folder already has a database. Extract a fresh copy to a new folder to start a new demo.');
        }
        $config = file_get_contents('.env.demo.example');
        $config = str_replace(['APP_KEY=', 'BLOCKCHAIN_SIGNING_KEY='], [
            'APP_KEY=base64:'.base64_encode(random_bytes(32)),
            'BLOCKCHAIN_SIGNING_KEY='.bin2hex(random_bytes(32)),
        ], $config);
        if (file_put_contents('.env', $config, LOCK_EX) === false) {
            failLaunch('Could not write the local .env configuration.');
        }
    }
    require __DIR__.'/vendor/autoload.php';
    $app = require __DIR__.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    if (! $app->environment('local') || config('database.default') !== 'sqlite' ||
        config('database.connections.sqlite.database') !== database_path('database.sqlite')) {
        failLaunch('This launcher uses a fresh local SQLite demo. Extract it in a new folder to keep a separate demo.');
    }
    if (!config('app.key') || !config('blockchain.signing_key')) {
        failLaunch('This .env is missing application keys. Extract into a new empty folder for a fresh demo.');
    }
    if (!is_file($db) && !touch($db)) {
        failLaunch('Could not create the SQLite database.');
    }
    $console = new Symfony\Component\Console\Output\ConsoleOutput();
    if ($kernel->call('migrate', ['--force' => true], $console) !== 0) {
        failLaunch('Database setup failed. See the message above.');
    }
    Illuminate\Support\Facades\DB::transaction(function () use ($kernel, $console) {
        if (!App\Models\User::exists()) {
            echo 'Creating the sample elections and accounts. This can take a moment.'.PHP_EOL;
            if ($kernel->call('db:seed', ['--force' => true], $console) !== 0) {
                throw new RuntimeException('Could not load the sample data.');
            }
        }
    });
    if (!is_dir(public_path('storage'))) {
        $kernel->call('storage:link', [], $console);
    }
    flock($lock, LOCK_UN);
    fclose($lock);
    exit(0);
}

if (runPhp([...$flags, __FILE__, '--initialize'], __DIR__) !== 0) {
    exit(1);
}
if (in_array('--prepare-only', $argv, true)) {
    exit(0);
}
$host = '127.0.0.1';
if (in_array('--phone', $argv, true)) {
    // Bind only to the chosen LAN adapter. VPNs can expose extra local addresses.
    $isPrivate = static function (string $address): bool {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)/', $address);
    };
    $addresses = array_values(array_unique(array_filter(gethostbynamel((string) gethostname()) ?: [], $isPrivate)));
    if (count($addresses) === 1) {
        $host = $addresses[0];
    } else {
        if ($addresses) echo 'Detected local addresses: '.implode(', ', $addresses).PHP_EOL;
        echo "Enter your PC's Wi-Fi IPv4 address (shown by ipconfig): ";
        $host = trim((string) fgets(STDIN));
        if (!$isPrivate($host)) failLaunch('Enter a private IPv4 address assigned to your PC.');
    }
    echo PHP_EOL.'Connect your phone to the same Wi-Fi.'.PHP_EOL;
}
echo PHP_EOL."Open http://{$host}:8002 in your browser. Keep this window open.".PHP_EOL;
$router = __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
exit(runPhp([...$flags, '-S', $host.':8002', $router], __DIR__.'/public'));
