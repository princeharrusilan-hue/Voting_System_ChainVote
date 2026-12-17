<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\ExperienceRequest;
use App\Models\Candidate;
use App\Models\CandidateExperience;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExperienceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function store(ExperienceRequest $request, Candidate $candidate): RedirectResponse
    {
        $experience = $candidate->experiences()->create($request->validated() + ['sort_order' => $candidate->experiences()->count()]);
        $this->audit->log('candidate.experience_added', $experience, "{$candidate->name}: {$experience->title}");

        return redirect()->route('comelec.candidates.show', $candidate)->with('status', 'Experience added.');
    }

    public function edit(CandidateExperience $experience): View
    {
        Gate::authorize('manage-candidate-content');

        return view('comelec.candidates.item-form', [
            'candidate' => $experience->candidate,
            'item' => $experience,
            'kind' => 'experience',
        ]);
    }

    public function update(ExperienceRequest $request, CandidateExperience $experience): RedirectResponse
    {
        $experience->update($request->validated());
        $this->audit->log('candidate.experience_updated', $experience, $experience->title);

        return redirect()->route('comelec.candidates.show', $experience->candidate_id)->with('status', 'Experience updated.');
    }

    public function destroy(CandidateExperience $experience): RedirectResponse
    {
        Gate::authorize('manage-candidate-content');

        $this->audit->log('candidate.experience_deleted', $experience, $experience->title);
        $experience->delete();

        return back()->with('status', 'Experience removed.');
    }
}
