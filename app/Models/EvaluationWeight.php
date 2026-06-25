<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluationWeight extends Model
{
    protected $table = 'evaluation_weights';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'position_id',
        'cv_weight', 'psychotest_weight', 'technical_weight',
        'cv_min_threshold', 'psychotest_min_threshold', 'technical_min_threshold',
        'threshold_highly_recommended',
        'qdrant_point_id', 'updated_at',
    ];

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }
}
