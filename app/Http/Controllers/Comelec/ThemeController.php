<?php

namespace App\Http\Controllers\Comelec;

use App\Enums\BackgroundTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\ThemeRequest;
use App\Models\Candidate;
use App\Models\Election;
use App\Services\AuditLogger;
use App\Services\Uploads\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Background theme for the Candidate Platform Viewer:
 * per election (default for all candidates) or per candidate (override).
 */
class ThemeController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $uploads,
        private readonly AuditLogger $audit,
    ) {}

    public function editElection(Election $election): View
    {
        Gate::authorize('manage-candidate-content');
        abort_if($election->is_demo, 404);

        return view('comelec.theme', [
            'election' => $election,
            'themes' => BackgroundTheme::cases(),
            'sample' => $election->candidates()->with('experiences', 'platforms', 'stanceMedia', 'position.election', 'viewSetting')->first(),
        ]);
    }

    public function updateElection(ThemeRequest $request, Election $election): RedirectResponse
    {
        abort_if($request->input('background_theme') === 'inherit', 422);

        $data = ['background_theme' => $request->input('background_theme')];
        if ($request->hasFile('background_image')) {
            $data['custom_background_path'] = $this->uploads->replace($election->custom_background_path, $request->file('background_image'), 'backgrounds');
        }

        $election->update($data);
        $this->audit->log('theme.election_updated', $election, $data['background_theme'], ['uploaded' => $request->hasFile('background_image')]);

        return back()->with('status', 'Election theme saved.');
    }

    public function updateCandidate(ThemeRequest $request, Candidate $candidate): RedirectResponse
    {
        $setting = $candidate->viewSetting()->firstOrNew();
        $theme = $request->input('background_theme');

        $setting->background_theme = $theme === 'inherit' ? null : $theme;
        $setting->updated_by = $request->user()->id;

        if ($request->hasFile('background_image')) {
            $setting->custom_background_path = $this->uploads->replace($setting->custom_background_path, $request->file('background_image'), 'backgrounds');
        }

        $setting->save();
        $this->audit->log('theme.candidate_updated', $candidate, "{$candidate->name}: {$theme}");

        return back()->with('status', 'Candidate theme saved.');
    }
}
