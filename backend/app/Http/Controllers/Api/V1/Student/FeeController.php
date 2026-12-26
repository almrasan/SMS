<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\StudentInvoice;
use App\Services\FeeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Always the signed-in student's own invoices and payments. */
class FeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $invoices = $this->invoices($request)->with(['semester.academicYear', 'payments' => fn ($query) => $query->latest('id')])->latest('id')->get();

        return response()->json(['data' => [
            'balance' => $invoices->reduce(fn ($sum, $invoice) => bcadd($sum, $invoice->balance, 2), '0.00'),
            'invoices' => $invoices,
        ]]);
    }

    public function receipt(Request $request, FeeService $fees, int $payment): Response
    {
        return $fees->receipt(Payment::whereIn('student_invoice_id', $this->invoices($request)->select('id'))->findOrFail($payment));
    }

    private function invoices(Request $request): Builder
    {
        return StudentInvoice::where('student_id', $request->user()->student?->id ?? abort(404, 'No student record is linked to this account.'));
    }
}
