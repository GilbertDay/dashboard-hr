<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InitialScreeningResult extends Model
{
    protected $table = 'initial_screening_results';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'application_id', 'cv_match_score', 'initial_rank',
        'ai_reasoning', 'retrieval_context', 'evaluated_at',
    ];

    protected $casts = [
        'retrieval_context' => 'array',
        'cv_match_score' => 'decimal:2',
        'evaluated_at' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }
}
