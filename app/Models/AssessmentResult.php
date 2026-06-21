<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentResult extends Model
{
    protected $table = 'assessment_results';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'application_id', 'input_by_hr_id',
        'psychotest_score', 'technical_score', 'interview_score',
        'hr_notes', 'test_date',
    ];

    protected $casts = [
        'psychotest_score' => 'decimal:2',
        'technical_score' => 'decimal:2',
        'interview_score' => 'decimal:2',
        'test_date' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }
}
