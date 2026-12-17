<?php

namespace App\Models;

use App\Enums\BackgroundTheme;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = ['position_id', 'ballot_number', 'name', 'party_list', 'course', 'year_level', 'photo_path'];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(CandidateExperience::class)->orderBy('sort_order')->orderBy('id');
    }

    public function platforms(): HasMany
    {
        return $this->hasMany(CandidatePlatform::class)->orderBy('sort_order')->orderBy('id');
    }

    public function viewSetting(): HasOne
    {
        return $this->hasOne(CandidateViewSetting::class);
    }

    public function stanceMedia(): HasOne
    {
        return $this->hasOne(CandidateStanceMedia::class);
    }

    public function election(): Election
    {
        return $this->position->election;
    }

    /** Detect concurrent edits to any section of the profile. */
    public function profileRevision(): string
    {
        return hash('sha256', json_encode([
            $this->id, $this->platforms, $this->experiences, $this->viewSetting, $this->stanceMedia,
        ], JSON_THROW_ON_ERROR));
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = mb_substr($words[0] ?? '', 0, 1);
        $last = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /**
     * Theme for the platform viewer: candidate override, else the election's.
     *
     * @return array{theme: BackgroundTheme, image: ?string}
     */
    public function resolvedTheme(): array
    {
        $setting = $this->viewSetting;
        $election = $this->position->election;

        if ($setting?->background_theme) {
            $theme = BackgroundTheme::tryFrom($setting->background_theme) ?? $election->theme();
            $image = $theme === BackgroundTheme::Custom ? $setting->customBackgroundUrl() : null;
        } else {
            $theme = $election->theme();
            $image = $theme === BackgroundTheme::Custom ? $election->customBackgroundUrl() : null;
        }

        // A "custom" theme without an image falls back to the dark preset.
        if ($theme === BackgroundTheme::Custom && ! $image) {
            $theme = BackgroundTheme::InkDark;
        }

        return ['theme' => $theme, 'image' => $image];
    }
}
