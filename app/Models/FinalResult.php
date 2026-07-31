<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalResult extends Model
{
    protected $table = 'final_results';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'application_id', 'final_score', 'final_rank',
        'system_category', 'final_category',
        'threshold_failed', 'failed_components',
        'ai_final_reasoning', 'component_score_breakdown',
        'is_overridden', 'overridden_by_hr_id', 'override_reason',
        'evaluated_at', 'overridden_at', 'status_active',
    ];

    protected $casts = [
        'final_score' => 'decimal:2',
        'threshold_failed' => 'boolean',
        'is_overridden' => 'boolean',
        'status_active' => 'boolean',
        'failed_components' => 'array',
        'component_score_breakdown' => 'array',
        'evaluated_at' => 'datetime',
        'overridden_at' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }
}
