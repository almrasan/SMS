<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * The file itself is on the private disk and is only reachable through the API.
 */
#[Fillable(['class_section_id', 'title', 'original_name', 'path', 'size', 'uploaded_by'])]
#[Hidden(['path', 'uploaded_by'])]
class LearningMaterial extends Model {}
