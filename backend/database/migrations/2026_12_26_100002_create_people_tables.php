<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->unsignedInteger('value')->default(0);
        });

        Schema::create('lecturers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('staff_number')->unique();
            $table->string('title')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('admission_records', function (Blueprint $table) {
            $table->id();
            $table->string('application_number')->unique();
            $table->foreignId('programme_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email')->index();
            $table->string('phone')->nullable();
            $table->date('date_of_birth');
            $table->text('address')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('admission_record_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('student_number')->unique();
            $table->date('date_of_birth')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('status')->default('active')->index();
            $table->timestamps();
        });

        Schema::create('student_programme_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('programme_id')->constrained()->restrictOnDelete();
            $table->foreignId('curriculum_id')->constrained('programme_curriculums')->restrictOnDelete();
            $table->string('status')->default('active');
            $table->date('enrolled_on');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_programme_enrolments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('admission_records');
        Schema::dropIfExists('lecturers');
        Schema::dropIfExists('number_sequences');
    }
};
