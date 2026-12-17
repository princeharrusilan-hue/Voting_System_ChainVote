<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Comelec;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\VerifyReceiptController;
use App\Http\Controllers\Voter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('start');
Route::get('/elections', HomeController::class)->name('home');

Route::get('/verify', [VerifyReceiptController::class, 'show'])->name('verify.show');
Route::post('/verify', [VerifyReceiptController::class, 'check'])->middleware('throttle:verify')->name('verify.check');

Route::get('/results', [ResultsController::class, 'index'])->name('results.index');
Route::get('/elections/{election}/results', [ResultsController::class, 'show'])
    ->middleware('results.released')
    ->name('results.show');

// Chatbot: available to guests (login page) and signed-in voters.
Route::post('/chat', [ChatController::class, 'send'])->middleware('throttle:chat')->name('chat.send');

/*
|--------------------------------------------------------------------------
| Signed-in users
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'password.changed'])->group(function () {

    // Sends each role to its own home page.
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->homeRoute()))->name('dashboard');

    /*
    | Voter
    */
    Route::middleware('role:voter')->group(function () {
        Route::post('/receipt/status', [VerifyReceiptController::class, 'check'])
            ->middleware('throttle:receipt-status')->name('receipt.status');
        Route::get('/voter', Voter\DashboardController::class)->block()->name('voter.dashboard');

        Route::middleware('election.open')->group(function () {
            Route::get('/elections/{election}/ballot', [Voter\BallotController::class, 'create'])->block()->name('ballot.create');
            Route::post('/elections/{election}/ballot/review', [Voter\BallotController::class, 'review'])->block()->name('ballot.review');
            Route::post('/elections/{election}/ballot', [Voter\BallotController::class, 'store'])
                ->middleware('throttle:vote')
                ->block()->name('ballot.store');
        });

        Route::get('/elections/{election}/receipt', Voter\ReceiptController::class)->block()->name('ballot.receipt');
    });

    /*
    | Admin
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::delete('elections', [Admin\ElectionController::class, 'destroySelected'])->name('elections.destroy-selected');
        Route::resource('elections', Admin\ElectionController::class);
        Route::patch('elections/{election}/status', [Admin\ElectionStatusController::class, 'update'])->name('elections.status');
        Route::patch('elections/{election}/live-results', [Admin\ElectionStatusController::class, 'liveResults'])->name('elections.live-results');

        Route::resource('elections.positions', Admin\PositionController::class)->shallow()->except(['index', 'show']);
        Route::resource('positions.candidates', Admin\CandidateController::class)->shallow()->except(['index', 'show']);

        Route::get('voters/import', [Admin\VoterImportController::class, 'create'])->name('voters.import');
        Route::post('voters/import', [Admin\VoterImportController::class, 'store'])->name('voters.import.store');
        Route::get('voters/import/template', [Admin\VoterImportController::class, 'template'])->name('voters.import.template');
        Route::get('voters/import/credentials', [Admin\VoterImportController::class, 'credentials'])->name('voters.import.credentials');
        Route::get('voters/remove-all', [Admin\VoterController::class, 'reviewRemoval'])->name('voters.remove-all');
        Route::delete('voters', [Admin\VoterController::class, 'destroySelected'])->name('voters.destroy-selected');
        Route::resource('voters', Admin\VoterController::class)->except(['show'])->parameters(['voters' => 'voter']);

        Route::get('elections/{election}/voters', [Admin\ElectionVoterController::class, 'index'])->name('elections.voters.index');
        Route::post('elections/{election}/voters', [Admin\ElectionVoterController::class, 'store'])->name('elections.voters.store');
        Route::patch('elections/{election}/voters/verify-all', [Admin\ElectionVoterController::class, 'verifyAll'])->name('elections.voters.verify-all');
        Route::patch('elections/{election}/voters/{electionVoter}', [Admin\ElectionVoterController::class, 'update'])->name('elections.voters.update');
        Route::delete('elections/{election}/voters/{electionVoter}', [Admin\ElectionVoterController::class, 'destroy'])->name('elections.voters.destroy');

        Route::resource('users', Admin\UserController::class)->except(['show']);

        Route::get('whitelist/template', [Admin\WhitelistController::class, 'template'])->name('whitelist.template');
        Route::post('whitelist/import', [Admin\WhitelistController::class, 'import'])->name('whitelist.import');
        Route::get('whitelist/remove-all', [Admin\WhitelistController::class, 'reviewRemoval'])->name('whitelist.remove-all');
        Route::delete('whitelist', [Admin\WhitelistController::class, 'destroySelected'])->name('whitelist.destroy-selected');
        Route::resource('whitelist', Admin\WhitelistController::class)->except(['show'])->parameters(['whitelist' => 'whitelist']);

        Route::get('audit-logs', Admin\AuditLogController::class)->name('audit-logs.index');

        Route::get('elections/{election}/chain', [Admin\BlockchainExplorerController::class, 'index'])->name('chain.index');
        Route::post('elections/{election}/chain/validate', [Admin\BlockchainExplorerController::class, 'validateChain'])->name('chain.validate');
        Route::post('elections/{election}/chain/seal', [Admin\BlockchainExplorerController::class, 'seal'])->name('chain.seal');
        Route::get('elections/{election}/chain/anchor', [Admin\BlockchainExplorerController::class, 'anchor'])->name('chain.anchor');
        Route::get('blocks/{block}', [Admin\BlockchainExplorerController::class, 'show'])->name('chain.block');

        Route::get('tamper-demo', [Admin\TamperDemoController::class, 'index'])->name('tamper.index');
        Route::post('tamper-demo/blocks/{block}', [Admin\TamperDemoController::class, 'tamper'])->name('tamper.block');
        Route::post('tamper-demo/restore', [Admin\TamperDemoController::class, 'restore'])->name('tamper.restore');
        Route::post('tamper-demo/reset', [Admin\TamperDemoController::class, 'reset'])->name('tamper.reset');
    });

    /*
    | COMELEC (admins may also open these pages)
    */
    Route::middleware('role:comelec,admin')->prefix('comelec')->name('comelec.')->group(function () {
        Route::patch('elections/{election}/live-results', [Admin\ElectionStatusController::class, 'liveResults'])->name('elections.live-results');
        Route::get('/', Comelec\DashboardController::class)->name('dashboard');

        Route::get('elections/{election}/schedule', [Comelec\ScheduleController::class, 'edit'])->name('schedule.edit');
        Route::put('elections/{election}/schedule', [Comelec\ScheduleController::class, 'update'])->name('schedule.update');

        Route::get('elections/{election}/theme', [Comelec\ThemeController::class, 'editElection'])->name('theme.election.edit');
        Route::put('elections/{election}/theme', [Comelec\ThemeController::class, 'updateElection'])->name('theme.election.update');

        Route::get('elections/{election}/candidates', [Comelec\CandidateContentController::class, 'index'])->name('candidates.index');
        Route::get('candidates/{candidate}', [Comelec\CandidateContentController::class, 'show'])->name('candidates.show');

        Route::put('candidates/{candidate}/profile', Comelec\SaveCandidateProfileController::class)->name('candidates.profile.update');

        Route::resource('candidates.experiences', Comelec\ExperienceController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);
        Route::resource('candidates.platforms', Comelec\PlatformController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);

        Route::put('candidates/{candidate}/theme', [Comelec\ThemeController::class, 'updateCandidate'])->name('theme.candidate.update');

        Route::put('candidates/{candidate}/stance', [Comelec\StanceMediaController::class, 'update'])->name('stance.update');
        Route::delete('candidates/{candidate}/stance/image', [Comelec\StanceMediaController::class, 'destroyImage'])->name('stance.image.destroy');

        Route::resource('faqs', Comelec\FaqController::class)->except(['show']);

        Route::get('chat-logs', [Comelec\ChatLogController::class, 'index'])->name('chat-logs.index');
        Route::get('chat-logs/{chatLog}', [Comelec\ChatLogController::class, 'show'])->name('chat-logs.show');
        Route::delete('chat-logs', [Comelec\ChatLogController::class, 'purge'])->name('chat-logs.purge');
    });
});

require __DIR__.'/auth.php';
