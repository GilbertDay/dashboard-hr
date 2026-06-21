<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeBaseContent extends Model
{
    protected $table = 'knowledge_base_contents';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id', 'position_id', 'category', 'title', 'content',
        'sync_status', 'chunk_count', 'qdrant_point_ids', 'last_synced_at',
    ];

    protected $casts = [
        'qdrant_point_ids' => 'array',
        'last_synced_at' => 'datetime',
    ];

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }
}
