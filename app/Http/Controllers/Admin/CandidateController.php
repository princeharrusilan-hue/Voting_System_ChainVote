<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CandidateRequest;
use App\Models\Candidate;
use App\Models\Position;
use App\Services\AuditLogger;
use App\Services\Uploads\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ImageUploadService $uploads,
    ) {}

    public function create(Position $position): View
    {
        Gate::authorize('modifyStructure', $position->election);

        return view('admin.candidates.form', [
            'position' => $position,
            'partyLists' => $this->partyLists($position),
            'candidate' => new Candidate(['ballot_number' => ($position->candidates()->max('ballot_number') ?? 0) + 1]),
        ]);
    }

    public function store(CandidateRequest $request, Position $position): RedirectResponse
    {
        Gate::authorize('modifyStructure', $position->election);

        $data = $request->safe()->only(['ballot_number', 'name', 'party_list', 'course', 'year_level']);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->uploads->store($request->file('photo'), 'candidates');
        }
        try {
            $candidate = DB::transaction(function () use ($request, $position, $data) {
                $candidate = $position->candidates()->create($data);
                if ($request->filled('platform_title')) {
                    $candidate->platforms()->create(['title' => $request->input('platform_title'), 'description' => $request->input('platform_description')]);
                }
                if ($request->filled('favor_text') || $request->filled('against_text')) {
                    $candidate->stanceMedia()->create($request->safe()->only(['favor_text', 'against_text']) + ['uploaded_by' => $request->user()->id]);
                }
                $this->audit->log('candidate.created', $candidate, $candidate->name, ['position' => $position->title]);
                return $candidate;
            });
        } catch (\Throwable $error) {
            $this->uploads->delete($data['photo_path'] ?? null);
            throw $error;
        }

        return redirect()->route('comelec.candidates.show', $candidate)->with('status', 'Profile added. You can now preview it or change its background.');
    }

    public function edit(Candidate $candidate): View
    {
        // Name/photo fixes are allowed while active; adding/removing is not.
        Gate::authorize('update', $candidate->position->election);

        return view('admin.candidates.form', [
            'position' => $candidate->position,
            'candidate' => $candidate,
            'partyLists' => $this->partyLists($candidate->position),
        ]);
    }

    public function update(CandidateRequest $request, Candidate $candidate): RedirectResponse
    {
        $election = $candidate->position->election;
        Gate::authorize('update', $election);

        $data = $request->safe()->only(['ballot_number', 'name', 'party_list', 'course', 'year_level']);

        // Ballot numbers identify candidates on printed materials; freeze them once voting starts.
        if ($election->structureLocked()) {
            unset($data['ballot_number']);
        }

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->uploads->replace($candidate->photo_path, $request->file('photo'), 'candidates');
        } elseif ($request->boolean('remove_photo')) {
            $this->uploads->delete($candidate->photo_path);
            $data['photo_path'] = null;
        }

        $candidate->update($data);
        $this->audit->log('candidate.updated', $candidate, $candidate->name);

        return redirect()->route('admin.elections.show', $election)->with('status', 'Candidate updated.');
    }

    private function partyLists(Position $position): array
    {
        return Candidate::whereHas('position', fn ($query) => $query->where('election_id', $position->election_id))
            ->whereNotNull('party_list')
            ->distinct()->orderBy('party_list')->pluck('party_list')->all();
    }

    public function destroy(Candidate $candidate): RedirectResponse
    {
        Gate::authorize('modifyStructure', $candidate->position->election);

        $this->uploads->delete($candidate->photo_path);
        $this->uploads->delete($candidate->stanceMedia?->image_path);
        $this->uploads->delete($candidate->viewSetting?->custom_background_path);

        $this->audit->log('candidate.deleted', $candidate, $candidate->name);
        $candidate->delete();

        return back()->with('status', 'Candidate removed.');
    }
}
