<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiConversation extends Model
{
    protected $fillable = [
        'user_id', 'session_id', 'role', 'content', 'tool_calls',
    ];

    protected $casts = [
        'tool_calls' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
