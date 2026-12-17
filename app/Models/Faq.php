<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    protected $fillable = ['election_id', 'question', 'answer', 'keywords', 'is_published', 'sort_order', 'created_by'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Published FAQs that apply to the given election (or to all). */
    public function scopeFor(Builder $query, ?Election $election): Builder
    {
        return $query->where(function (Builder $q) use ($election) {
            $q->whereNull('election_id');
            if ($election) {
                $q->orWhere('election_id', $election->id);
            }
        });
    }
}
