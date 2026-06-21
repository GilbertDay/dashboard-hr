<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    protected $table = 'candidates';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id', 'full_name', 'email', 'phone', 'social_media_links', 'created_at'];

    protected $casts = [
        'social_media_links' => 'array',
        'created_at' => 'datetime',
    ];

    public function applications()
    {
        return $this->hasMany(Application::class, 'candidate_id');
    }
}
