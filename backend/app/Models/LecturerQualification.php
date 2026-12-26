<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['lecturer_id', 'title', 'institution', 'year'])]
class LecturerQualification extends Model {}
