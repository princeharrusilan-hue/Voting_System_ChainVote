<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CandidateViewSetting extends Model
{
    protected $fillable = ['candidate_id', 'background_theme', 'custom_background_path', 'updated_by'];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function customBackgroundUrl(): ?string
    {
        return $this->custom_background_path ? Storage::disk('public')->url($this->custom_background_path) : null;
    }
}
