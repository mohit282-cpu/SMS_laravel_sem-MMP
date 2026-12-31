<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    protected $fillable = [
        'institution_name',
        'department_name',
        'department_id',
        'title',
        'academic_year',
        'semester',
        'assessment_date',
        'generated_date',
        'logo_path',
        'header_text',
        'footer_text',
        'pass_rule',
        'is_published',
        'created_by',
    ];

    protected $casts = [
        'assessment_date' => 'date',
        'generated_date' => 'date',
        'is_published' => 'boolean',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function results()
    {
        return $this->hasMany(AssessmentResult::class, 'assessment_id');
    }
}
