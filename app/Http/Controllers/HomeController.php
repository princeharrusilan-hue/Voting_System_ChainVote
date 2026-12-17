<?php

namespace App\Http\Controllers;

use App\Enums\ElectionStatus;
use App\Models\Block;
use App\Models\Election;
use App\Models\Faq;
use App\Models\User;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, ElectionLifecycle $lifecycle): View
    {
        $bulletin = $lifecycle->bulletin();
        $featured = $bulletin->first();
        $featured?->load(['positions.candidates.platforms', 'positions.candidates.experiences', 'positions.candidates.viewSetting', 'positions.candidates.stanceMedia', 'positions.candidates.position.election']);
        $entry = $request->user()?->isVoter() && $featured
            ? $featured->electionVoters()->where('user_id', $request->user()->id)->first()
            : null;

        return view('public.home', [
            'otherElections' => $bulletin->skip(1),
            'entry' => $entry,
            'featured' => $featured,
            'faqs' => Faq::published()->for($featured)->take(6)->get(),
            'stats' => [
                'elections' => Election::real()->where('status', ElectionStatus::Closed)->count(),
                'blocks' => Block::where('block_index', '>', 0)->whereIn('election_id', Election::real()->select('id'))->count(),
                'voters' => User::voters()->where('is_active', true)->count(),
            ],
        ]);
    }
}
