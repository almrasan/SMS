<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\AnnouncementFeedController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Lecturer\AssignmentController as LecturerAssignmentController;
use App\Http\Controllers\Api\V1\Lecturer\ClassController;
use App\Http\Controllers\Api\V1\Lecturer\MaterialController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\Student\AssignmentController as StudentAssignmentController;
use App\Http\Controllers\Api\V1\Student\FeeController;
use App\Http\Controllers\Api\V1\Student\StudentPortalController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::middleware('throttle:password-reset')->group(function () {
        Route::post('auth/forgot-password', [PasswordResetController::class, 'send']);
        Route::post('auth/reset-password', [PasswordResetController::class, 'reset']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::middleware('active')->group(function () {
            Route::get('auth/me', [AuthController::class, 'me']);
            Route::put('auth/password', [AuthController::class, 'changePassword'])->middleware('throttle:6,1');
            Route::get('announcements', AnnouncementFeedController::class);
            Route::get('notifications', [NotificationController::class, 'index']);
            Route::post('notifications/read', [NotificationController::class, 'read']);

            Route::prefix('tickets')->middleware('permission:access-lecturer-portal|access-student-portal')->group(function () {
                Route::get('/', [TicketController::class, 'index']);
                Route::post('/', [TicketController::class, 'store'])->middleware('throttle:10,1');
                Route::get('{ticket}', [TicketController::class, 'show'])->whereNumber('ticket');
                Route::post('{ticket}/messages', [TicketController::class, 'reply'])->whereNumber('ticket')->middleware('throttle:20,1');
            });

            Route::prefix('admin')->middleware('permission:access-admin-portal')->group(function () {
                Route::get('dashboard', Admin\DashboardController::class);
                Route::get('dashboard/charts', Admin\DashboardChartController::class);
                // Each report checks its own permission.
                Route::get('reports', [Admin\ReportController::class, 'index']);
                Route::get('reports/{report}', [Admin\ReportController::class, 'show']);
                Route::get('reports/{report}/export', [Admin\ReportController::class, 'export'])->middleware('throttle:20,1');

                Route::get('audit-logs', Admin\AuditLogController::class)->middleware('permission:view-audit-log');
                Route::apiResource('announcements', Admin\AnnouncementController::class)->middleware('permission:manage-announcements');

                Route::prefix('tickets')->middleware('permission:manage-tickets')->group(function () {
                    Route::get('/', [Admin\TicketController::class, 'index']);
                    Route::get('{ticket}', [Admin\TicketController::class, 'show']);
                    Route::post('{ticket}/messages', [Admin\TicketController::class, 'reply']);
                    Route::put('{ticket}/status', [Admin\TicketController::class, 'status']);
                });

                Route::middleware('permission:manage-users')->group(function () {
                    Route::get('users', [Admin\UserController::class, 'index']);
                    Route::put('users/{user}/status', [Admin\UserController::class, 'status']);
                    Route::post('users/{user}/reset-password', [Admin\UserController::class, 'resetPassword']);
                    // Saving a lecturer also changes their sign-in account.
                    Route::apiResource('lecturers', Admin\LecturerController::class)->except(['index', 'show']);
                    Route::apiResource('lecturer-qualifications', Admin\LecturerQualificationController::class)->except(['index', 'show']);
                });
                Route::middleware('permission:manage-staff')->group(function () {
                    Route::post('users', [Admin\UserController::class, 'store']);
                    Route::put('users/{user}', [Admin\UserController::class, 'update']);
                });

                Route::middleware('permission:manage-admissions')->group(function () {
                    Route::apiResource('admissions', Admin\AdmissionController::class);
                    Route::post('admissions/{id}/approve', [Admin\AdmissionController::class, 'approve']);
                    Route::post('admissions/{id}/reject', [Admin\AdmissionController::class, 'reject']);
                    // Students are created only by approving an admission.
                    Route::apiResource('students', Admin\StudentController::class)->only(['index', 'show', 'update']);
                    // Scoped: a document is found only under its own student.
                    Route::prefix('students/{student}/documents')->scopeBindings()->group(function () {
                        Route::get('/', [Admin\StudentDocumentController::class, 'index']);
                        Route::post('/', [Admin\StudentDocumentController::class, 'store'])->middleware('throttle:30,1');
                        Route::get('{document}/download', [Admin\StudentDocumentController::class, 'download']);
                        Route::delete('{document}', [Admin\StudentDocumentController::class, 'destroy']);
                    });
                });

                Route::middleware('permission:manage-fees')->group(function () {
                    Route::apiResource('fee-structures', Admin\FeeStructureController::class);
                    Route::apiResource('invoices', Admin\InvoiceController::class)->only(['index', 'show', 'store']);
                    Route::post('invoices/{invoice}/payments', [Admin\InvoiceController::class, 'pay']);
                    Route::post('invoices/{invoice}/cancel', [Admin\InvoiceController::class, 'cancel']);
                    Route::post('payments/{payment}/reverse', [Admin\InvoiceController::class, 'reverse']);
                    Route::get('payments/{payment}/receipt', [Admin\InvoiceController::class, 'receipt'])->middleware('throttle:30,1');
                });

                // Lists that forms and reports of other areas also need.
                Route::apiResource('programmes', Admin\ProgrammeController::class)->only(['index', 'show'])
                    ->middleware('permission:manage-academics|manage-admissions|manage-fees');
                Route::apiResource('departments', Admin\DepartmentController::class)->only(['index', 'show'])
                    ->middleware('permission:manage-academics|manage-admissions');
                Route::apiResource('academic-years', Admin\AcademicYearController::class)->only(['index', 'show'])
                    ->middleware('permission:manage-academics|manage-admissions');
                Route::apiResource('semesters', Admin\SemesterController::class)->only(['index', 'show'])
                    ->middleware('permission:manage-academics|manage-fees');
                Route::middleware('permission:manage-academics')->group(function () {
                    Route::apiResource('programmes', Admin\ProgrammeController::class)->except(['index', 'show']);
                    Route::apiResource('academic-years', Admin\AcademicYearController::class)->except(['index', 'show']);
                    Route::apiResource('departments', Admin\DepartmentController::class)->except(['index', 'show']);
                    Route::apiResource('lecturers', Admin\LecturerController::class)->only(['index', 'show']);
                    Route::apiResource('lecturer-qualifications', Admin\LecturerQualificationController::class)->only(['index', 'show']);
                    Route::apiResource('semesters', Admin\SemesterController::class)->except(['index', 'show']);
                    Route::apiResources([
                        'faculties' => Admin\FacultyController::class,
                        'subjects' => Admin\SubjectController::class,
                        'curriculums' => Admin\CurriculumController::class,
                        'curriculum-subjects' => Admin\CurriculumSubjectController::class,
                        'class-sections' => Admin\ClassSectionController::class,
                        'grade-scales' => Admin\GradeScaleController::class,
                    ]);
                    Route::post('grade-scales/{id}/approve', [Admin\GradeScaleController::class, 'approve']);

                    Route::prefix('class-sections/{section}/results')->group(function () {
                        Route::get('/', [Admin\ResultController::class, 'show']);
                        Route::post('approve', [Admin\ResultController::class, 'approve']);
                        Route::post('return', [Admin\ResultController::class, 'return']);
                        Route::post('publish', [Admin\ResultController::class, 'publish']);
                    });
                });
            });

            Route::prefix('lecturer/classes')->middleware('permission:access-lecturer-portal')->group(function () {
                Route::get('/', [ClassController::class, 'index']);
                Route::get('{class}', [ClassController::class, 'show']);
                Route::post('{class}/sessions', [ClassController::class, 'storeSession']);
                Route::put('{class}/sessions/{session}/attendance', [ClassController::class, 'saveAttendance']);
                Route::post('{class}/assessments', [ClassController::class, 'storeAssessment']);
                Route::delete('{class}/assessments/{assessment}', [ClassController::class, 'destroyAssessment']);
                Route::put('{class}/assessments/{assessment}/marks', [ClassController::class, 'saveMarks']);
                Route::get('{class}/materials', [MaterialController::class, 'index']);
                Route::post('{class}/materials', [MaterialController::class, 'store'])->middleware('throttle:30,1');
                Route::get('{class}/materials/{material}/download', [MaterialController::class, 'download']);
                Route::delete('{class}/materials/{material}', [MaterialController::class, 'destroy']);
                Route::get('{class}/assignments', [LecturerAssignmentController::class, 'index']);
                Route::post('{class}/assignments', [LecturerAssignmentController::class, 'store']);
                Route::put('{class}/assignments/{assignment}', [LecturerAssignmentController::class, 'update']);
                Route::delete('{class}/assignments/{assignment}', [LecturerAssignmentController::class, 'destroy']);
                Route::get('{class}/assignments/{assignment}/submissions/{submission}/download', [LecturerAssignmentController::class, 'download']);
                Route::post('{class}/results/submit', [ClassController::class, 'submitResults']);
            });

            Route::prefix('student')->middleware('permission:access-student-portal')->group(function () {
                Route::get('profile', [StudentPortalController::class, 'profile']);
                Route::get('documents', [StudentPortalController::class, 'documents']);
                Route::get('documents/{document}/download', [StudentPortalController::class, 'downloadDocument'])->whereNumber('document');
                Route::get('materials', [StudentPortalController::class, 'materials']);
                Route::get('materials/{material}/download', [StudentPortalController::class, 'downloadMaterial'])->whereNumber('material');
                Route::get('fees', [FeeController::class, 'index']);
                Route::get('payments/{payment}/receipt', [FeeController::class, 'receipt'])->whereNumber('payment')->middleware('throttle:30,1');
                Route::get('assignments', [StudentAssignmentController::class, 'index']);
                Route::post('assignments/{assignment}/submission', [StudentAssignmentController::class, 'submit'])->whereNumber('assignment')->middleware('throttle:20,1');
                Route::get('assignments/{assignment}/submission/download', [StudentAssignmentController::class, 'download'])->whereNumber('assignment');
                Route::get('registrations', [StudentPortalController::class, 'registrations']);
                Route::post('registrations', [StudentPortalController::class, 'register']);
                Route::delete('registrations/{enrolment}', [StudentPortalController::class, 'drop']);
                Route::get('available-classes', [StudentPortalController::class, 'availableClasses']);
                Route::get('attendance', [StudentPortalController::class, 'attendance']);
                Route::get('results', [StudentPortalController::class, 'results']);
                Route::get('results/pdf', [StudentPortalController::class, 'resultSheet'])->middleware('throttle:10,1');
            });
        });
    });
});
