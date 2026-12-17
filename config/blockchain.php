<?php

/*
|--------------------------------------------------------------------------
| ChainVote blockchain settings
|--------------------------------------------------------------------------
|
| Every number that controls the chain lives here so it can be explained
| (and changed) without touching code.
|
*/

return [

    /*
    | Proof-of-work difficulty: how many leading hexadecimal zeros a block
    | hash must have. Each extra zero makes mining ~16x harder.
    |   3 -> ~4,000 tries   (instant)
    |   4 -> ~65,000 tries  (well under a second in PHP)
    |   5 -> ~1,000,000 tries (about a second or more)
    */
    'difficulty' => (int) env('BLOCKCHAIN_DIFFICULTY', 4),

    /*
    | Safety cap so a misconfigured difficulty can never hang a request.
    */
    'max_mining_attempts' => 50_000_000,

    /*
    | Batching. Ballots wait in a pending pool and are sealed into one block:
    |  - immediately when `block_size` ballots are pending, or
    |  - every `seal_interval_minutes` if at least `min_batch` are pending, or
    |  - when the election closes (everything left, any count).
    | Batching stops a block's timestamp from revealing when one person voted.
    */
    'block_size' => (int) env('BLOCKCHAIN_BLOCK_SIZE', 10),
    'min_batch' => (int) env('BLOCKCHAIN_MIN_BATCH', 3),
    'seal_interval_minutes' => (int) env('BLOCKCHAIN_SEAL_INTERVAL_MINUTES', 5),

    /*
    | Authority seal. Each block hash is signed with HMAC-SHA256 using this
    | key. The key is kept in .env, NOT in the database, so someone who can
    | only edit the database cannot forge valid blocks.
    */
    'signing_key' => env('BLOCKCHAIN_SIGNING_KEY'),

    /*
    | Tamper demo for the defense. Only works on elections flagged is_demo.
    */
    'tamper_demo' => (bool) env('BLOCKCHAIN_TAMPER_DEMO', false),

];
