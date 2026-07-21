<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    protected $table = 'positions';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'slug', 'name', 'department', 'job_description',
        'minimum_requirements', 'skills', 'is_active', 'created_at',
        'type', 'salary', 'benefits',
    ];

    protected $casts = [
        'skills' => 'array',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'salary' => 'integer',
    ];

    public function evaluationWeight()
    {
        return $this->hasOne(EvaluationWeight::class, 'position_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'position_id');
    }
}
