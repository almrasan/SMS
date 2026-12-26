<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Never deleted. A mistake is reversed with a reason and stays in the history. */
#[Fillable(['receipt_number', 'student_invoice_id', 'amount', 'method', 'reference', 'paid_on', 'recorded_by'])]
#[Hidden(['recorded_by', 'reversed_by'])]
class Payment extends Model
{
    public const METHODS = ['cash', 'bank-transfer', 'card', 'cheque'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date:Y-m-d', 'reversed_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentInvoice::class, 'student_invoice_id');
    }
}
