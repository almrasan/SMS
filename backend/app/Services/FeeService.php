<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change to money goes through here. All arithmetic uses bcmath decimals. */
class FeeService
{
    public function __construct(private NumberSequence $numbers) {}

    /**
     * Invoices one student, or every active student the fee applies to. A student is never
     * invoiced twice for the same fee and semester, unless the earlier invoice was cancelled.
     */
    public function issue(int $feeId, int $semesterId, string $dueOn, ?string $studentNumber, User $actor): int
    {
        return DB::transaction(function () use ($feeId, $semesterId, $dueOn, $studentNumber, $actor) {
            // The lock makes two people issuing the same fee wait for each other.
            $fee = FeeStructure::lockForUpdate()->findOrFail($feeId);
            if (! $fee->is_active) {
                throw ValidationException::withMessages(['fee_structure_id' => 'This fee is not active.']);
            }

            $students = Student::with('user')->where('status', 'active')
                ->when($fee->programme_id, fn ($query, $id) => $query->whereRelation('activeEnrolment', 'programme_id', $id))
                ->when($studentNumber, fn ($query, $number) => $query->where('student_number', $number))
                ->whereNotIn('id', StudentInvoice::where('fee_structure_id', $fee->id)->where('semester_id', $semesterId)
                    ->where('status', '!=', 'cancelled')->select('student_id'))
                ->orderBy('id')->get();
            if ($students->isEmpty()) {
                throw ValidationException::withMessages($studentNumber
                    ? ['student_number' => 'No active student with this number needs this fee. Check the number, the programme and existing invoices.']
                    : ['fee_structure_id' => 'Every student this fee applies to already has an invoice for this semester.']);
            }

            foreach ($students as $student) {
                $invoice = StudentInvoice::create([
                    'invoice_number' => $this->numbers->next('INV'), 'student_id' => $student->id, 'fee_structure_id' => $fee->id,
                    'semester_id' => $semesterId, 'description' => $fee->name, 'amount' => $fee->amount, 'due_on' => $dueOn,
                ]);
                Notifier::user($student->user, "New invoice {$invoice->invoice_number}: {$fee->name}", '/student/fees');
            }
            AuditLog::record('invoices.issued', $actor, $fee, ['semester_id' => $semesterId, 'due_on' => $dueOn, 'student_number' => $studentNumber, 'count' => $students->count()]);

            return $students->count();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function pay(StudentInvoice $invoice, array $data, User $actor): void
    {
        DB::transaction(function () use ($invoice, $data, $actor) {
            $invoice = $this->lock($invoice->id);
            abort_if($invoice->status === 'cancelled', 409, 'This invoice was cancelled.');
            if (bccomp((string) $data['amount'], $invoice->balance, 2) > 0) {
                throw ValidationException::withMessages(['amount' => "The balance is only LKR {$invoice->balance}."]);
            }

            $payment = $invoice->payments()->create([...$data, 'receipt_number' => $this->numbers->next('RCP'), 'recorded_by' => $actor->id]);
            $this->refreshTotals($invoice);
            AuditLog::record('payment.recorded', $actor, $payment, $payment->only('receipt_number', 'amount', 'method', 'reference'));
            Notifier::user($invoice->student->user, "Payment received for {$invoice->invoice_number}", '/student/fees');
        });
    }

    public function reverse(Payment $payment, string $reason, User $actor): void
    {
        DB::transaction(function () use ($payment, $reason, $actor) {
            $invoice = $this->lock($payment->student_invoice_id);
            $payment->refresh();
            abort_if($payment->reversed_at !== null, 409, 'This payment was already reversed.');

            $payment->forceFill(['reversed_at' => now(), 'reversed_by' => $actor->id, 'reversal_reason' => $reason])->save();
            $this->refreshTotals($invoice);
            AuditLog::record('payment.reversed', $actor, $payment, ['receipt_number' => $payment->receipt_number, 'amount' => $payment->amount, 'reason' => $reason]);
            Notifier::user($invoice->student->user, "Payment {$payment->receipt_number} was reversed", '/student/fees');
        });
    }

    public function cancel(StudentInvoice $invoice, string $reason, User $actor): void
    {
        DB::transaction(function () use ($invoice, $reason, $actor) {
            $invoice = $this->lock($invoice->id);
            abort_if($invoice->status === 'cancelled', 409, 'This invoice was already cancelled.');
            abort_if(bccomp($invoice->paid_amount, '0', 2) > 0, 409, 'Reverse the payments before cancelling this invoice.');

            $invoice->forceFill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();
            AuditLog::record('invoice.cancelled', $actor, $invoice, ['invoice_number' => $invoice->invoice_number, 'reason' => $reason]);
            Notifier::user($invoice->student->user, "Invoice {$invoice->invoice_number} was cancelled", '/student/fees');
        });
    }

    public function receipt(Payment $payment): Response
    {
        return Pdf::loadView('reports.receipt', ['payment' => $payment->load('invoice.student.user', 'invoice.semester.academicYear')])
            ->setOption('isFontSubsettingEnabled', true)->download("{$payment->receipt_number}.pdf");
    }

    private function lock(int $invoiceId): StudentInvoice
    {
        return StudentInvoice::with('student.user')->lockForUpdate()->findOrFail($invoiceId);
    }

    private function refreshTotals(StudentInvoice $invoice): void
    {
        $paid = $invoice->payments()->whereNull('reversed_at')->get()->reduce(fn ($sum, $payment) => bcadd($sum, $payment->amount, 2), '0.00');
        $invoice->forceFill([
            'paid_amount' => $paid,
            'status' => match (true) {
                bccomp($paid, $invoice->amount, 2) >= 0 => 'paid',
                bccomp($paid, '0', 2) > 0 => 'partial',
                default => 'unpaid',
            },
        ])->save();
    }
}
