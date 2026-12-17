<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CandidateStanceMedia extends Model
{
    protected $table = 'candidate_stance_media';

    protected $fillable = ['candidate_id', 'image_path', 'favor_text', 'against_text', 'uploaded_by'];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function hasContent(): bool
    {
        return (bool) ($this->image_path || $this->favor_text || $this->against_text);
    }

    /** Text fields are stored one point per line. */
    public function favorPoints(): array
    {
        return self::lines($this->favor_text);
    }

    public function againstPoints(): array
    {
        return self::lines($this->against_text);
    }

    private static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text) ?: [])));
    }
}
