<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlternativePosition extends Model
{
    protected $table = 'alternative_positions';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'application_id', 'position_id', 'similarity_score', 'recommendation_reason',
    ];

    protected $casts = ['similarity_score' => 'decimal:2'];

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }
}
