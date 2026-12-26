<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * One per student and assignment. updated_at is when the current file was handed in.
 */
#[Fillable(['assignment_id', 'student_id', 'original_name', 'path', 'size', 'uploaded_by'])]
#[Hidden(['path', 'uploaded_by'])]
class AssignmentSubmission extends Model {}
