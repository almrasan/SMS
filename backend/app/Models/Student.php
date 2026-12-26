<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'admission_record_id', 'student_number', 'date_of_birth', 'phone', 'address', 'status'])]
class Student extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programmeEnrolments(): HasMany
    {
        return $this->hasMany(ProgrammeEnrolment::class);
    }

    public function activeEnrolment(): HasOne
    {
        return $this->hasOne(ProgrammeEnrolment::class)->where('status', 'active');
    }

    public function subjectEnrolments(): HasMany
    {
        return $this->hasMany(SubjectEnrolment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function courseResults(): HasMany
    {
        return $this->hasMany(CourseResult::class);
    }
}
