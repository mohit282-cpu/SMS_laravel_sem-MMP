<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentResultSubject extends Model
{
    protected $fillable = [
        'assessment_result_id',
        'subject_id',
        'subject_name',
        'full_marks',
        'pass_marks',
        'obtained_marks',
        'attendance_percentage',
        'remarks',
        'sort_order',
    ];

    protected $casts = [
        'full_marks' => 'float',
        'pass_marks' => 'float',
        'obtained_marks' => 'float',
        'attendance_percentage' => 'float',
        'sort_order' => 'integer',
    ];

    public function assessmentResult()
    {
        return $this->belongsTo(AssessmentResult::class, 'assessment_result_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
