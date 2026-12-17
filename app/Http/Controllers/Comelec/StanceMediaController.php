<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\StanceMediaRequest;
use App\Models\Candidate;
use App\Services\AuditLogger;
use App\Services\Uploads\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * In Favor / Against content per candidate: an uploaded infographic, and/or
 * text points used by the built-in two-column template.
 */
class StanceMediaController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $uploads,
        private readonly AuditLogger $audit,
    ) {}

    public function update(StanceMediaRequest $request, Candidate $candidate): RedirectResponse
    {
        $media = $candidate->stanceMedia()->firstOrNew();
        $media->favor_text = $request->input('favor_text');
        $media->against_text = $request->input('against_text');
        $media->uploaded_by = $request->user()->id;

        if ($request->hasFile('image')) {
            $media->image_path = $this->uploads->replace($media->image_path, $request->file('image'), 'stances');
        }

        $media->save();
        $this->audit->log('stance.updated', $candidate, $candidate->name, ['image_uploaded' => $request->hasFile('image')]);

        return back()->with('status', 'In Favor / Against content saved.');
    }

    public function destroyImage(Candidate $candidate): RedirectResponse
    {
        Gate::authorize('manage-candidate-content');

        $media = $candidate->stanceMedia;
        if ($media?->image_path) {
            $this->uploads->delete($media->image_path);
            $media->update(['image_path' => null]);
            $this->audit->log('stance.image_deleted', $candidate, $candidate->name);
        }

        return back()->with('status', 'Image removed. The text template will be shown instead.');
    }
}
