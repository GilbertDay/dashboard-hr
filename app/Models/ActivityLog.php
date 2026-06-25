<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasUuids;

    protected $table = 'activity_logs';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'hr_user_id',
        'module',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(HrUser::class, 'hr_user_id');
    }
}
