<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('lecturer_id')->constrained()->restrictOnDelete();
            $table->string('code');
            $table->unsignedSmallInteger('capacity');
            $table->string('timetable')->nullable();
            $table->string('results_status')->default('draft')->index();
            $table->text('results_note')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'subject_id', 'code']);
        });

        Schema::create('student_subject_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_section_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('registered')->index();
            $table->timestamps();
            $table->unique(['student_id', 'class_section_id']);
        });

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_section_id')->constrained()->restrictOnDelete();
            $table->date('held_on');
            $table->time('starts_at');
            $table->string('topic')->nullable();
            $table->timestamps();
            $table->unique(['class_section_id', 'held_on', 'starts_at']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('status');
            $table->timestamps();
            $table->unique(['class_session_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('student_subject_enrolments');
        Schema::dropIfExists('class_sections');
    }
};
