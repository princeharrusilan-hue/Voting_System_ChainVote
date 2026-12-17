<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\CandidateProfileRequest;
use App\Models\Candidate;
use App\Services\AuditLogger;
use App\Services\Uploads\ImageUploadService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveCandidateProfileController extends Controller
{
    public function __invoke(CandidateProfileRequest $request, Candidate $candidate, ImageUploadService $uploads, AuditLogger $audit): RedirectResponse
    {
        abort_if($candidate->election()->is_demo, 404);
        $data = $request->validated();
        $files = [];
        try {
            foreach (['image' => 'stances', 'background_image' => 'backgrounds'] as $field => $folder) {
                if ($request->hasFile($field)) {
                    $files[$field] = $uploads->store($request->file($field), $folder);
                }
            }
            $replaced = DB::transaction(function () use ($candidate, $request, $data, $files, $audit) {
                $profile = Candidate::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                if (!hash_equals($profile->profileRevision(), $data['revision'])) {
                    throw ValidationException::withMessages(['revision' => 'This profile changed in another tab. Reopen it from All candidates before saving.']);
                }
                $this->saveRows($profile->platforms(), $data['platforms'] ?? []);
                $this->saveRows($profile->experiences(), $data['experiences'] ?? []);

                $media = $profile->stanceMedia()->firstOrNew();
                $oldStance = $media->image_path;
                $media->fill(Arr::only($data, ['favor_text', 'against_text']));
                $media->uploaded_by = $request->user()->id;
                $media->image_path = $files['image'] ?? ($request->boolean('remove_image') ? null : $oldStance);
                $media->save();

                $setting = $profile->viewSetting()->firstOrNew();
                $oldBackground = $setting->custom_background_path;
                $setting->background_theme = $data['background_theme'] === 'inherit' ? null : $data['background_theme'];
                $setting->updated_by = $request->user()->id;
                $setting->custom_background_path = $files['background_image'] ?? $oldBackground;
                $setting->save();
                $audit->log('candidate.profile_updated', $profile, $profile->name);

                return array_filter([
                    $media->image_path !== $oldStance ? $oldStance : null,
                    $setting->custom_background_path !== $oldBackground ? $oldBackground : null,
                ]);
            }, 3);
        } catch (Throwable $error) {
            foreach ($files as $file) {
                $uploads->delete($file);
            }
            throw $error;
        }
        foreach ($replaced as $file) {
            $uploads->delete($file);
        }

        return redirect()->route('comelec.candidates.show', $candidate)->with('status', 'Profile changes saved.');
    }

    private function saveRows(HasMany $relation, array $rows): void
    {
        $kept = [];
        foreach (array_values($rows) as $index => $row) {
            $item = empty($row['id']) ? $relation->make() : (clone $relation)->findOrFail($row['id']);
            $item->fill(Arr::except($row, ['id']) + ['sort_order' => $index])->save();
            $kept[] = $item->id;
        }
        $relation->whereNotIn('id', $kept)->delete();
    }
}
