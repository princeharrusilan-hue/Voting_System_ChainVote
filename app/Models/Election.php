<?php

namespace App\Models;

use App\Enums\BackgroundTheme;
use App\Enums\ElectionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Election extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'start_at',
        'end_at',
        'status',
        'live_results',
        'background_theme',
        'custom_background_path',
        'is_demo',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'status' => ElectionStatus::class,
            'live_results' => 'boolean',
            'is_demo' => 'boolean',
            'background_theme' => BackgroundTheme::class,
        ];
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class)->orderBy('sort_order')->orderBy('id');
    }

    public function candidates(): HasManyThrough
    {
        return $this->hasManyThrough(Candidate::class, Position::class);
    }

    public function electionVoters(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class)->orderBy('block_index');
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function anchors(): HasMany
    {
        return $this->hasMany(ChainAnchor::class)->latest('created_at');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_demo', false);
    }

    public function isDraft(): bool
    {
        return $this->status === ElectionStatus::Draft;
    }

    public function isActive(): bool
    {
        return $this->status === ElectionStatus::Active;
    }

    public function isClosed(): bool
    {
        return $this->status === ElectionStatus::Closed;
    }

    /** Voting is allowed only when active AND inside the schedule window. */
    public function isOpen(): bool
    {
        return $this->isActive() && now()->between($this->start_at, $this->end_at);
    }

    public function hasNotStarted(): bool
    {
        return now()->lt($this->start_at);
    }

    public function isPastEnd(): bool
    {
        return now()->gt($this->end_at);
    }

    /** Results are public after closing, or earlier if live results are on. */
    public function resultsReleased(): bool
    {
        return $this->isClosed() || ($this->isActive() && $this->live_results);
    }

    /** Positions and candidates may only change while in draft. */
    public function structureLocked(): bool
    {
        return ! $this->isDraft();
    }

    public function theme(): BackgroundTheme
    {
        return $this->background_theme ?? BackgroundTheme::MinimalLight;
    }

    public function customBackgroundUrl(): ?string
    {
        return $this->custom_background_path ? Storage::disk('public')->url($this->custom_background_path) : null;
    }
}
