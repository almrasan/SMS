<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_section_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->decimal('weight', 5, 2);
            $table->decimal('max_marks', 6, 2);
            $table->timestamps();
            $table->unique(['class_section_id', 'name']);
        });

        Schema::create('assessment_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->decimal('marks', 6, 2);
            $table->timestamps();
            $table->unique(['assessment_id', 'student_id']);
        });

        Schema::create('grade_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('grade_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_scale_id')->constrained()->cascadeOnDelete();
            $table->string('grade');
            $table->decimal('min_percent', 5, 2);
            $table->decimal('grade_point', 3, 2);
            $table->unique(['grade_scale_id', 'grade']);
            $table->unique(['grade_scale_id', 'min_percent']);
        });

        Schema::create('course_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_section_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_scale_id')->constrained()->restrictOnDelete();
            $table->decimal('credits', 4, 1);
            $table->decimal('percent', 5, 2);
            $table->string('grade');
            $table->decimal('grade_point', 3, 2);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['student_id', 'class_section_id']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('audience')->default('all');
            $table->timestamp('published_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('course_results');
        Schema::dropIfExists('grade_bands');
        Schema::dropIfExists('grade_scales');
        Schema::dropIfExists('assessment_marks');
        Schema::dropIfExists('assessments');
    }
};
