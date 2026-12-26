<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionRecord;
use App\Models\ClassSection;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $semester = Semester::with('academicYear')
            ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->first();

        return response()->json(['data' => [
            'semester' => $semester ? "{$semester->academicYear->name} · {$semester->name}" : null,
            // Each person sees figures for their own areas only.
            ...($user->can('manage-admissions') ? [
                'pending_admissions' => AdmissionRecord::where('status', 'pending')->count(),
                'students' => Student::where('status', 'active')->count(),
            ] : []),
            ...($user->can('manage-academics') ? [
                'submitted_results' => ClassSection::where('results_status', 'submitted')->count(),
                'lecturers' => Lecturer::count(),
                'programmes' => Programme::where('is_active', true)->count(),
            ] : []),
            ...($user->can('manage-tickets') ? [
                'open_tickets' => SupportTicket::where('status', '!=', 'closed')->count(),
            ] : []),
            ...($user->can('manage-fees') ? [
                'outstanding_fees' => number_format((float) StudentInvoice::owing()->sum(DB::raw('amount - paid_amount')), 2, '.', ''),
                'overdue_invoices' => StudentInvoice::overdue()->count(),
            ] : []),
        ]]);
    }
}
