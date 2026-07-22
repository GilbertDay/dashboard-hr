<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Position;

class KnowledgeBaseChunks extends Model
{
    protected $table = 'knowledge_base_chunks';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'id', 'content_id', 'position_id', 'category', 'chunk_index', 'chunk_text',
    ];

    public function content()
    {
        return $this->belongsTo(KnowledgeBaseContent::class, 'content_id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }
}
