<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A fee that can be invoiced. No programme means it applies to all of them. */
#[Fillable(['programme_id', 'name', 'category', 'amount', 'is_active'])]
class FeeStructure extends Model
{
    public const CATEGORIES = ['registration', 'tuition', 'examination', 'library', 'other'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
