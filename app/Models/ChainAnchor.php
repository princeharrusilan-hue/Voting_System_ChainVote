<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChainAnchor extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['election_id', 'block_index', 'head_hash', 'method', 'exported_by'];

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function exporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exported_by');
    }
}
