<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Voter\BallotRequest;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Services\Voting\BallotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BallotController extends Controller
{
    public function __construct(private readonly BallotService $ballots) {}

    public function create(Request $request, Election $election): View|RedirectResponse
    {
        if ($redirect = $this->ensureEligible($request, $election)) {
            return $redirect;
        }

        $reviews = $request->session()->get($this->reviewKey($request, $election), []);
        $reviewId = $request->query('review');
        if ($reviewId !== null) {
            if (! is_string($reviewId) || ! isset($reviews[$reviewId])) {
                return $this->reviewAgain($election);
            }
            $draft = $reviews[$reviewId];
        } else {
            // Resume the most recent review, including drafts from the previous UI.
            $draft = $reviews ? end($reviews) : $request->session()->get("ballot_draft.{$election->id}", []);
            if ((string) $request->old('ballot_election') === (string) $election->id) {
                $draft = $request->old('selections', []);
            }
        }

        $election->load([
            'positions.candidates.experiences',
            'positions.candidates.platforms',
            'positions.candidates.stanceMedia',
            'positions.candidates.viewSetting',
            'positions.candidates.position.election',
        ]);

        return view('voter.ballot', [
            'election' => $election,
            'draft' => is_array($draft) ? $draft : [],
        ]);
    }

    public function review(BallotRequest $request, Election $election): View|RedirectResponse
    {
        if ($redirect = $this->ensureEligible($request, $election)) {
            return $redirect;
        }

        $raw = $request->validated('selections');
        try {
            $selections = $this->ballots->normalizeSelections($election, $raw);
        } catch (ValidationException $error) {
            return $this->correctChoices($election, $raw, $error);
        }

        // Each review has a separate, immutable snapshot. Links carry only its random ID.
        $reviewId = (string) Str::uuid();
        $request->session()->put($this->reviewKey($request, $election).'.'.$reviewId, $raw);

        $election->load('positions.candidates');

        return view('voter.review', [
            'election' => $election,
            'selections' => $selections,
            'reviewId' => $reviewId,
        ]);
    }

    public function store(Request $request, Election $election): RedirectResponse
    {
        if ($redirect = $this->ensureEligible($request, $election)) {
            return $redirect;
        }

        $reviewId = $request->input('review_id');
        $reviews = $request->session()->get($this->reviewKey($request, $election), []);
        if (! is_string($reviewId) || ! isset($reviews[$reviewId])) {
            return $this->reviewAgain($election);
        }
        $raw = $reviews[$reviewId];

        try {
            $selections = $this->ballots->normalizeSelections($election, $raw);
        } catch (ValidationException $error) {
            return $this->correctChoices($election, $raw, $error);
        }

        try {
            $receipt = $this->ballots->cast($request->user(), $election, $selections);
        } catch (ValidationException $e) {
            return redirect()->route('voter.dashboard')->with('error', collect($e->errors())->flatten()->first());
        }

        $request->session()->forget([$this->reviewKey($request, $election), "ballot_draft.{$election->id}"]);
        // Only the receipt page consumes this handoff, even if another tab navigates first.
        $request->session()->put("new_receipt.{$election->id}", $receipt);

        return redirect()->route('ballot.receipt', $election);
    }

    private function correctChoices(Election $election, array $raw, ValidationException $error): RedirectResponse
    {
        return redirect()->route('ballot.create', $election)
            ->withErrors($error->errors())
            ->withInput(['ballot_election' => $election->id, 'selections' => $raw]);
    }

    private function ensureEligible(Request $request, Election $election): ?RedirectResponse
    {
        $eligibility = ElectionVoter::where('election_id', $election->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $eligibility || ! $eligibility->is_verified) {
            return redirect()->route('voter.dashboard')->with('error', 'You are not a verified voter for this election. Please contact COMELEC.');
        }

        if ($eligibility->has_voted) {
            return redirect()->route('voter.dashboard')->with('status', 'You have already voted in this election.');
        }

        return null;
    }

    private function reviewKey(Request $request, Election $election): string
    {
        return "ballot_reviews.{$request->user()->id}.{$election->id}";
    }

    private function reviewAgain(Election $election): RedirectResponse
    {
        return redirect()->route('ballot.create', $election)
            ->with('error', 'This review is no longer available. Review your choices again before you cast.');
    }
}
