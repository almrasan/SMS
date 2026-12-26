<?php

namespace App\Services;

use App\Models\AdmissionRecord;
use App\Models\AuditLog;
use App\Models\Curriculum;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdmissionService
{
    public function __construct(private NumberSequence $numbers) {}

    /**
     * Creates the account, student record and programme enrolment in one step.
     */
    public function approve(int $id, User $actor): Student
    {
        return DB::transaction(function () use ($id, $actor) {
            $admission = $this->review($id, $actor, 'approved');

            if (User::where('email', $admission->email)->exists()) {
                throw ValidationException::withMessages(['email' => 'An account with this email already exists.']);
            }

            $curriculum = Curriculum::where('programme_id', $admission->programme_id)
                ->where('is_active', true)->latest('id')->first();
            if (! $curriculum) {
                throw ValidationException::withMessages(['programme_id' => 'This programme has no active curriculum.']);
            }

            $user = User::create([
                'name' => $admission->name,
                'email' => $admission->email,
                'password' => Str::password(32),
            ]);
            $user->assignRole('student');

            $student = Student::create([
                'user_id' => $user->id,
                'admission_record_id' => $admission->id,
                'student_number' => $this->numbers->next('HEI'),
                'date_of_birth' => $admission->date_of_birth,
                'phone' => $admission->phone,
                'address' => $admission->address,
            ]);
            $student->programmeEnrolments()->create([
                'programme_id' => $admission->programme_id,
                'curriculum_id' => $curriculum->id,
                'enrolled_on' => today(),
            ]);
            AuditLog::record('admission_record.approved', $actor, $admission, ['student_number' => $student->student_number]);

            return $student->load('user:id,name,email');
        });
    }

    public function reject(int $id, User $actor, string $reason): AdmissionRecord
    {
        return DB::transaction(function () use ($id, $actor, $reason) {
            $admission = $this->review($id, $actor, 'rejected', $reason);
            AuditLog::record('admission_record.rejected', $actor, $admission, ['reason' => $reason]);

            return $admission;
        });
    }

    private function review(int $id, User $actor, string $status, ?string $reason = null): AdmissionRecord
    {
        $admission = AdmissionRecord::lockForUpdate()->findOrFail($id);
        abort_if($admission->status !== 'pending', 409, 'This application has already been reviewed.');

        $admission->forceFill([
            'status' => $status,
            'rejection_reason' => $reason,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ])->save();

        return $admission;
    }
}
