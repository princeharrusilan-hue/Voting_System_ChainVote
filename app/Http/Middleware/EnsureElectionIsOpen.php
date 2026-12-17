<?php

namespace App\Http\Middleware;

use App\Models\Election;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks ballot routes outside the election window (server time, Asia/Manila).
 */
class EnsureElectionIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $election = $request->route('election');

        if (! $election instanceof Election || $election->is_demo || ! $election->isOpen()) {
            $message = match (true) {
                ! $election instanceof Election => 'Election not found.',
                $election->hasNotStarted() => 'Voting has not started yet. It opens '.$election->start_at->format('M j, Y g:i A').'.',
                default => 'Voting for this election is closed.',
            };

            return redirect()->route('voter.dashboard')->with('error', $message);
        }

        return $next($request);
    }
}
