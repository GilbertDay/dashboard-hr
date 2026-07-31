<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    protected $table = 'applications';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id', 'candidate_id', 'position_id', 'cv_file_path', 'stage_status', 'applied_at',
    ];

    protected $casts = ['applied_at' => 'datetime'];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class, 'candidate_id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function cvProfile()
    {
        return $this->hasOne(CvProfile::class, 'application_id');
    }

    public function initialScreeningResult()
    {
        return $this->hasOne(InitialScreeningResult::class, 'application_id');
    }

    public function assessmentResult()
    {
        return $this->hasOne(AssessmentResult::class, 'application_id');
    }

    public function finalResult()
    {
        return $this->hasOne(FinalResult::class, 'application_id');
    }

    public function activeFinalResult()
    {
        return $this->hasOne(FinalResult::class, 'application_id')
            ->where('status_active', true);
    }

    public function alternativePositions()
    {
        return $this->hasMany(AlternativePosition::class, 'application_id');
    }
}
