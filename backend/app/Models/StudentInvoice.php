<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Description and amount are copied from the fee, so later fee changes do not alter issued invoices.
 * paid_amount and status are kept up to date by FeeService only.
 */
#[Fillable(['invoice_number', 'student_id', 'fee_structure_id', 'semester_id', 'description', 'amount', 'due_on'])]
#[Appends(['balance', 'is_overdue'])]
class StudentInvoice extends Model
{
    protected $attributes = ['status' => 'unpaid', 'paid_amount' => '0.00'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'due_on' => 'date:Y-m-d'];
    }

    protected function balance(): Attribute
    {
        return Attribute::get(fn () => $this->status === 'cancelled' ? '0.00' : bcsub($this->amount, $this->paid_amount, 2));
    }

    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn () => in_array($this->status, ['unpaid', 'partial']) && $this->due_on->lt(today()));
    }

    public function scopeOwing(Builder $query): void
    {
        $query->whereIn('status', ['unpaid', 'partial']);
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->owing()->whereDate('due_on', '<', today());
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
