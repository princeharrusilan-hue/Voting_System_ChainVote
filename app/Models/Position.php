<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use HasFactory;

    protected $fillable = ['election_id', 'title', 'seats', 'sort_order', 'allow_abstain'];

    protected function casts(): array
    {
        return ['allow_abstain' => 'boolean', 'seats' => 'integer'];
    }

    /** More than one winner (e.g. Senator): voters may choose up to `seats` candidates. */
    public function isMultiSeat(): bool
    {
        return $this->seats > 1;
    }

    /** "Choose one", "Choose up to 12", plus abstain hint. */
    public function instruction(): string
    {
        $base = $this->isMultiSeat() ? "Choose up to {$this->seats}" : 'Choose one';

        return $base.($this->allow_abstain ? ' or abstain' : '');
    }

    public function missingChoiceMessage(): string
    {
        $action = $this->allow_abstain ? 'Choose a candidate or select Abstain' : 'Choose a candidate';

        return "{$action} for {$this->title}.";
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    /** Candidates appear in ballot-number order, never by any metric. */
    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class)->orderBy('ballot_number')->orderBy('name');
    }
}
