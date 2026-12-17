<?php

use App\Models\ChatLog;
use Illuminate\Support\Facades\Schedule;

/*
| Run the scheduler with:  php artisan schedule:work   (development)
| or a cron entry calling: php artisan schedule:run    (every minute)
|
| Without the scheduler the system still works: blocks seal when they fill
| up, and expired elections close themselves when results are opened.
*/

// Close expired elections and seal batches that have waited long enough.
Schedule::command('election:tick')->everyMinute()->withoutOverlapping();

// Delete chat logs older than CHATBOT_RETENTION_DAYS.
Schedule::command('model:prune', ['--model' => [ChatLog::class]])->daily();
