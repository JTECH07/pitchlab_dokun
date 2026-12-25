<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokunEmbedding extends Model
{
    protected $fillable = [
        'source_type', 'source_id', 'chunk_index', 'title', 'content',
        'content_hash', 'embedding', 'embedding_provider', 'embedding_model',
    ];

    protected $casts = [
        'embedding' => 'array',
        'chunk_index' => 'integer',
    ];
}
