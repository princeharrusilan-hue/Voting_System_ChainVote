<?php

namespace App\Providers;

use App\Models\Election;
use App\Models\User;
use App\Services\Blockchain\BlockBuilder;
use App\Services\Blockchain\BlockSigner;
use App\Services\Blockchain\ChainValidator;
use App\Services\Blockchain\ProofOfWork;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BlockSigner::class, fn () => new BlockSigner((string) config('blockchain.signing_key')));
        $this->app->singleton(ProofOfWork::class, fn () => new ProofOfWork((int) config('blockchain.max_mining_attempts')));
        $this->app->singleton(BlockBuilder::class);
        $this->app->singleton(ChainValidator::class);
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureGates();

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        Paginator::defaultView('components.pagination');

        // Sidebar links that need an election use the active one, else the latest.
        View::composer('components.layouts.panel', function ($view) {
            $view->with('navElection', Election::real()
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'draft' THEN 1 ELSE 2 END")
                ->latest('start_at')
                ->first());
        });
    }

    private function configureRateLimiting(): void
    {
        // 3 ballot submissions per minute per voter.
        RateLimiter::for('vote', fn (Request $request) => Limit::perMinute(3)->by('vote:'.($request->user()?->id ?: $request->ip())));

        // Account sign-up, per IP.
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by('register:'.$request->ip()));

        // Receipt lookups, per IP.
        RateLimiter::for('receipt-status', fn (Request $request) => Limit::perMinute(12)->by('receipt-status:'.$request->user()->id));
        RateLimiter::for('verify', fn (Request $request) => Limit::perMinute(10)->by('verify:'.$request->ip()));

        // Chatbot: per user, or per IP for guests.
        RateLimiter::for('chat', function (Request $request) {
            $key = 'chat:'.($request->user()?->id ?: $request->ip());

            return [
                Limit::perMinute((int) config('chatbot.per_minute'))->by($key.':m')
                    ->response(fn () => response()->json(['reply' => 'You are sending messages too quickly. Please wait a minute and try again.', 'source' => 'refused'], 429)),
                Limit::perDay((int) config('chatbot.per_day'))->by($key.':d')
                    ->response(fn () => response()->json(['reply' => 'You have reached today\'s message limit. Please contact COMELEC directly for further help.', 'source' => 'refused'], 429)),
            ];
        });
    }

    private function configureGates(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Experiences, platforms, themes, stance media.
        Gate::define('manage-candidate-content', fn (User $user) => $user->isAdmin() || $user->isComelec());

        // FAQs and chat logs.
        Gate::define('manage-chatbot', fn (User $user) => $user->isAdmin() || $user->isComelec());

        // Blockchain explorer, validation, sealing, anchors.
        Gate::define('view-chain', fn (User $user) => $user->isAdmin());
    }
}
