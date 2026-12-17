<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Models\ElectionVoter;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ElectionLifecycle $lifecycle): View
    {
        $entries = ElectionVoter::with('election')
            ->where('user_id', $request->user()->id)
            ->get()
            ->filter(fn (ElectionVoter $ev) => $ev->election && ! $ev->election->is_demo && ! $ev->election->isDraft())
            ->each(fn (ElectionVoter $ev) => $lifecycle->closeIfExpired($ev->election))
            ->sortByDesc(fn (ElectionVoter $ev) => [$ev->election->isOpen(), $ev->election->end_at])
            ->values();

        return view('voter.dashboard', ['entries' => $entries]);
    }
}
