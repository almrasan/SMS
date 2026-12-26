<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', "{$role}@example.com")->firstOrFail());
    }

    private function fee(array $data = []): int
    {
        return $this->as('finance-officer')->postJson('/api/v1/admin/fee-structures', $data + [
            'name' => 'Tuition', 'category' => 'tuition', 'amount' => '1000.10', 'is_active' => true, 'programme_id' => Programme::firstOrFail()->id,
        ])->assertCreated()->json('data.id');
    }

    private function issue(int $fee, ?string $student = null): TestResponse
    {
        return $this->postJson('/api/v1/admin/invoices', [
            'fee_structure_id' => $fee, 'semester_id' => Semester::firstOrFail()->id, 'due_on' => today()->addWeek()->toDateString(), 'student_number' => $student,
        ]);
    }

    private function invoice(): StudentInvoice
    {
        $this->issue($this->fee())->assertCreated();

        return StudentInvoice::latest('id')->firstOrFail();
    }

    private function pay(StudentInvoice $invoice, string $amount, array $data = []): TestResponse
    {
        return $this->postJson("/api/v1/admin/invoices/{$invoice->id}/payments", $data + ['amount' => $amount, 'method' => 'cash', 'paid_on' => today()->toDateString()]);
    }

    public function test_students_are_invoiced_once_per_fee_and_semester(): void
    {
        $user = User::factory()->create();
        Student::create(['user_id' => $user->id, 'student_number' => 'T-1']); // Not in the programme.
        $number = Student::firstOrFail()->student_number;
        $fee = $this->fee();

        $this->issue($fee, 'T-1')->assertJsonValidationErrors('student_number');
        $this->issue($fee)->assertCreated()->assertJsonPath('data.issued', 1);
        $this->issue($fee)->assertJsonValidationErrors('fee_structure_id');
        $this->issue($fee, $number)->assertJsonValidationErrors('student_number');

        // After cancelling, the student can be invoiced again.
        $this->postJson('/api/v1/admin/invoices/'.StudentInvoice::firstOrFail()->id.'/cancel', ['reason' => 'Wrong date'])->assertOk()->assertJsonPath('data.balance', '0.00');
        $this->issue($fee, $number)->assertCreated();

        // A fee without a programme reaches everyone; an inactive one nobody.
        $this->issue($this->fee(['programme_id' => null]))->assertJsonPath('data.issued', 2);
        $this->issue($this->fee(['is_active' => false]))->assertJsonValidationErrors('fee_structure_id');
    }

    public function test_later_fee_changes_do_not_alter_invoices(): void
    {
        $invoice = $this->invoice();
        $this->putJson("/api/v1/admin/fee-structures/{$invoice->fee_structure_id}", ['name' => 'New', 'category' => 'tuition', 'amount' => 5, 'is_active' => true])->assertOk();
        $this->getJson("/api/v1/admin/invoices/{$invoice->id}")->assertJsonPath('data.amount', '1000.10')->assertJsonPath('data.description', 'Tuition');
        $this->deleteJson("/api/v1/admin/fee-structures/{$invoice->fee_structure_id}")->assertConflict();
    }

    public function test_part_payments_reversal_and_exact_decimals(): void
    {
        $invoice = $this->invoice();
        $this->pay($invoice, '0.10')->assertOk()->assertJsonPath('data.balance', '1000.00')->assertJsonPath('data.status', 'partial');
        $this->pay($invoice, '0.20')->assertJsonPath('data.balance', '999.80');
        $this->pay($invoice, '999.81')->assertJsonValidationErrors('amount');
        $this->pay($invoice, '999.80')->assertJsonPath('data.balance', '0.00')->assertJsonPath('data.status', 'paid');
        $this->postJson("/api/v1/admin/invoices/{$invoice->id}/cancel", ['reason' => 'x'])->assertConflict();

        $payment = Payment::latest('id')->firstOrFail();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/reverse")->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/admin/payments/{$payment->id}/reverse", ['reason' => 'Bounced'])->assertOk()->assertJsonPath('data.balance', '999.80')->assertJsonPath('data.status', 'partial');
        $this->postJson("/api/v1/admin/payments/{$payment->id}/reverse", ['reason' => 'Again'])->assertConflict();

        $this->assertDatabaseCount('payments', 3);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.reversed', 'auditable_id' => $payment->id]);
    }

    public function test_payment_input_is_checked(): void
    {
        $invoice = $this->invoice();
        foreach (['0', '-5', '1.001'] as $amount) {
            $this->pay($invoice, $amount)->assertJsonValidationErrors('amount');
        }
        $this->pay($invoice, '5', ['method' => 'cheque'])->assertJsonValidationErrors('reference');
        $this->pay($invoice, '5', ['paid_on' => today()->addDay()->toDateString()])->assertJsonValidationErrors('paid_on');
        $this->postJson("/api/v1/admin/invoices/{$invoice->id}/cancel", ['reason' => 'Mistake'])->assertOk();
        $this->pay($invoice, '5')->assertConflict();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_overdue_list_dashboard_and_reports(): void
    {
        $invoice = $this->invoice();
        $this->pay($invoice, '100.10')->assertOk();
        $this->getJson('/api/v1/admin/invoices?status=overdue')->assertJsonCount(0, 'data');
        $this->travel(8)->days();

        $this->getJson('/api/v1/admin/invoices?status=overdue')->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_overdue', true);
        $this->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.outstanding_fees', '900.00')->assertJsonPath('data.overdue_invoices', 1);
        $this->getJson('/api/v1/admin/reports/fees')->assertJsonPath('data.rows.0.8', '900.00')->assertJsonPath('data.rows.0.9', 'Overdue');
        $this->getJson('/api/v1/admin/reports/payments')->assertJsonPath('data.rows.0.7', '100.10');
        $row = $this->getJson('/api/v1/admin/reports/outstanding')->assertJsonPath('data.total', 1)->json('data.rows.0');
        $this->assertSame([1, '1000.10', '100.10', '900.00', '900.00', $invoice->due_on->format('Y-m-d')], array_slice($row, 3));
        foreach (['fees', 'outstanding', 'payments'] as $report) {
            $this->get("/api/v1/admin/reports/$report/export?format=pdf")->assertOk();
            $this->get("/api/v1/admin/reports/$report/export?format=xlsx")->assertOk();
        }
    }

    public function test_student_sees_only_their_own_fees(): void
    {
        $invoice = $this->invoice();
        $this->pay($invoice, '100.10')->assertOk()->assertJsonMissingPath('data.student.date_of_birth');
        $payment = Payment::firstOrFail()->id;

        $this->as('student')->getJson('/api/v1/student/fees')->assertOk()->assertJsonPath('data.balance', '900.00')->assertJsonPath('data.invoices.0.payments.0.id', $payment);
        $this->assertStringStartsWith('%PDF', $this->get("/api/v1/student/payments/$payment/receipt")->assertOk()->getContent());

        $user = User::factory()->create();
        $user->assignRole('student');
        Student::create(['user_id' => $user->id, 'student_number' => 'T-1']);
        $this->actingAs($user)->getJson('/api/v1/student/fees')->assertJsonPath('data.invoices', []);
        $this->getJson("/api/v1/student/payments/$payment/receipt")->assertNotFound();

        foreach (['registrar', 'academic-officer', 'lecturer', 'student'] as $role) {
            $this->as($role)->getJson("/api/v1/admin/invoices/{$invoice->id}")->assertForbidden();
            $this->postJson("/api/v1/admin/invoices/{$invoice->id}/payments")->assertForbidden();
            $this->postJson("/api/v1/admin/payments/$payment/reverse")->assertForbidden();
            $this->getJson("/api/v1/admin/payments/$payment/receipt")->assertForbidden();
        }
    }
}
