<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\PlatformRequest;
use App\Models\Candidate;
use App\Models\CandidatePlatform;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlatformController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function store(PlatformRequest $request, Candidate $candidate): RedirectResponse
    {
        $platform = $candidate->platforms()->create($request->validated() + ['sort_order' => $candidate->platforms()->count()]);
        $this->audit->log('candidate.platform_added', $platform, "{$candidate->name}: {$platform->title}");

        return redirect()->route('comelec.candidates.show', $candidate)->with('status', 'Platform added.');
    }

    public function edit(CandidatePlatform $platform): View
    {
        Gate::authorize('manage-candidate-content');

        return view('comelec.candidates.item-form', [
            'candidate' => $platform->candidate,
            'item' => $platform,
            'kind' => 'platform',
        ]);
    }

    public function update(PlatformRequest $request, CandidatePlatform $platform): RedirectResponse
    {
        $platform->update($request->validated());
        $this->audit->log('candidate.platform_updated', $platform, $platform->title);

        return redirect()->route('comelec.candidates.show', $platform->candidate_id)->with('status', 'Platform updated.');
    }

    public function destroy(CandidatePlatform $platform): RedirectResponse
    {
        Gate::authorize('manage-candidate-content');

        $this->audit->log('candidate.platform_deleted', $platform, $platform->title);
        $platform->delete();

        return back()->with('status', 'Platform removed.');
    }
}
