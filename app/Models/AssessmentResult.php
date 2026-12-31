<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentResult extends Model
{
    protected $fillable = [
        'assessment_id',
        'student_record_id',
        'public_token',
        'student_name',
        'normalized_name',
        'roll_no',
        'dob',
        'semester',
        'department_name',
        'academic_year',
        'registration_no',
        'total_full_marks',
        'total_pass_marks',
        'total_obtained_marks',
        'percentage',
        'overall_status',
        'is_published',
        'published_at',
    ];

    protected $hidden = [
        'id',
        'normalized_name',
        'student_record_id',
    ];

    protected $casts = [
        'total_full_marks' => 'float',
        'total_pass_marks' => 'float',
        'total_obtained_marks' => 'float',
        'percentage' => 'float',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }

    public function subjects()
    {
        return $this->hasMany(AssessmentResultSubject::class, 'assessment_result_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
