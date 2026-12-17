<?php

namespace App\Http\Controllers;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Services\Voting\ElectionLifecycle;
use App\Services\Voting\TallyService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ResultsController extends Controller
{
    public function index(ElectionLifecycle $lifecycle): View
    {
        Election::real()->where('status', ElectionStatus::Active)->get()->each(fn ($e) => $lifecycle->closeIfExpired($e));

        $elections = Election::real()
            ->where(fn ($q) => $q->where('status', ElectionStatus::Closed)
                ->orWhere(fn ($q) => $q->where('status', ElectionStatus::Active)->where('live_results', true)))
            ->latest('end_at')
            ->get();

        return view('public.results-index', ['elections' => $elections]);
    }

    public function show(Request $request, Election $election, TallyService $tally): Response
    {
        abort_if($election->is_demo && ! auth()->user()?->isAdmin(), 404);

        $view = $request->boolean('board') ? 'public.results-board' : 'public.results';

        return response()->view($view, [
            'election' => $election,
            'tally' => $tally->tally($election),
            'turnout' => [
                'voted' => $election->electionVoters()->where('has_voted', true)->count(),
                'eligible' => $election->electionVoters()->where('is_verified', true)->count(),
            ],
        ])->header('Cache-Control', 'private, no-store')->header('X-Results-State', $election->isClosed() ? 'final' : 'live');
    }
}
