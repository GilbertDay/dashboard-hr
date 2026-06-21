<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CvProfile extends Model
{
    protected $table = 'cv_profiles';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'application_id', 'structured_data',
        'education_history', 'work_history', 'skills', 'processed_at',
    ];

    protected $casts = [
        'structured_data' => 'array',
        'processed_at' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }
}
