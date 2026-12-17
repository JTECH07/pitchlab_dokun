<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoryProgress extends Model
{
    protected $table = 'story_progress';

    protected $fillable = ['story_id', 'user_id', 'completed_at'];

    protected $casts = ['completed_at' => 'datetime'];

    public function story()
    {
        return $this->belongsTo(Story::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
