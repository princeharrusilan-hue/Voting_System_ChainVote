<?php

namespace App\Http\Middleware;

use App\Models\Election;
use App\Services\Voting\ElectionLifecycle;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Results stay hidden until the election closes, unless an admin turned on
 * live results. Admins can always preview.
 */
class EnsureResultsReleased
{
    public function __construct(private readonly ElectionLifecycle $lifecycle) {}

    public function handle(Request $request, Closure $next): Response
    {
        $election = $request->route('election');

        if ($election instanceof Election) {
            $this->lifecycle->closeIfExpired($election);

            if ($election->resultsReleased() || $request->user()?->isAdmin()) {
                return $next($request);
            }
        }

        if ($request->boolean('board')) {
            return response('Live results are hidden.', 403)->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('home')->with('error', 'Results have not been published.');
    }
}
