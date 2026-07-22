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
    ];

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function chunks()
    {
        return $this->hasMany(KnowledgeBaseChunks::class, 'content_id');
    }
}
