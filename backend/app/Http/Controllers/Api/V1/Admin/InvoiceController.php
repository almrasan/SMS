<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\StudentInvoice;
use App\Services\FeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    /** Finance staff see who owes what, not the rest of the student record. */
    private const WITH = ['student:id,user_id,student_number', 'student.user:id,name', 'semester.academicYear'];

    public function __construct(private FeeService $fees) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid', 'overdue', 'cancelled'])],
            'per_page' => ['integer', 'between:1,100'],
        ]);
        $term = '%'.addcslashes($request->string('search'), '%_\\').'%';
        $status = $request->string('status')->toString();

        return JsonResource::collection(
            StudentInvoice::with(self::WITH)
                ->where(fn ($query) => $query->where('invoice_number', 'like', $term)->orWhere('description', 'like', $term)
                    ->orWhereRelation('student', 'student_number', 'like', $term)->orWhereRelation('student.user', 'name', 'like', $term))
                ->when($status, fn ($query) => $status === 'overdue' ? $query->overdue() : $query->where('status', $status))
                ->latest('id')->paginate($request->integer('per_page', 15)),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fee_structure_id' => ['required', 'integer', 'exists:fee_structures,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'student_number' => ['nullable', 'string', 'max:30'],
        ]);
        $count = $this->fees->issue((int) $data['fee_structure_id'], (int) $data['semester_id'], $data['due_on'], $data['student_number'] ?? null, $request->user());

        return response()->json(['data' => ['issued' => $count]], 201);
    }

    public function show(StudentInvoice $invoice): JsonResource
    {
        return new JsonResource($invoice->load([...self::WITH, 'payments' => fn ($query) => $query->latest('id')]));
    }

    public function pay(Request $request, StudentInvoice $invoice): JsonResource
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'required_unless:method,cash', 'string', 'max:100'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], ['reference.required_unless' => 'Enter the bank, card or cheque reference.'], ['paid_on' => 'payment date']);
        $this->fees->pay($invoice, $data, $request->user());

        return $this->show($invoice->refresh());
    }

    public function cancel(Request $request, StudentInvoice $invoice): JsonResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->fees->cancel($invoice, $data['reason'], $request->user());

        return $this->show($invoice->refresh());
    }

    public function reverse(Request $request, Payment $payment): JsonResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->fees->reverse($payment, $data['reason'], $request->user());

        return $this->show($payment->invoice()->firstOrFail());
    }

    public function receipt(Payment $payment): Response
    {
        return $this->fees->receipt($payment);
    }
}
