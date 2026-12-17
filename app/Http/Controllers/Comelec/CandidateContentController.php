<?php

namespace App\Http\Controllers\Comelec;

use App\Enums\BackgroundTheme;
use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * COMELEC's view of candidates: everything shown in the Platform and
 * In Favor / Against viewers is edited from here.
 */
class CandidateContentController extends Controller
{
    public function index(Election $election): View
    {
        Gate::authorize('manage-candidate-content');
        abort_if($election->is_demo, 404);

        $election->load(['positions.candidates' => fn ($q) => $q->withCount(['experiences', 'platforms'])->with('stanceMedia', 'viewSetting')]);

        return view('comelec.candidates.index', ['election' => $election]);
    }

    public function show(Candidate $candidate): View
    {
        Gate::authorize('manage-candidate-content');

        $candidate->load('position.election', 'experiences', 'platforms', 'stanceMedia', 'viewSetting');

        return view('comelec.candidates.show', [
            'candidate' => $candidate,
            'election' => $candidate->position->election,
            'themes' => BackgroundTheme::cases(),
        ]);
    }
}
