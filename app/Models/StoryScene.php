<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Model;

class StoryScene extends Model
{
    protected $fillable = [
        'story_id', 'position', 'title', 'narrative', 'image_path', 'audio_path',
        'local_word', 'local_translation', 'quiz_question', 'quiz_options', 'quiz_answer',
    ];

    protected $casts = [
        'quiz_options' => 'array',
        'position' => 'integer',
    ];

    public function story()
    {
        return $this->belongsTo(Story::class);
    }

    public function getImageUrlAttribute(): string
    {
        return MediaStorage::url($this->image_path, $this->story?->artisan?->image_url ?? 'images/hero/hero_dokun.png');
    }

    public function getAudioUrlAttribute(): ?string
    {
        if (! $this->audio_path) {
            return null;
        }

        return MediaStorage::url($this->audio_path);
    }
}
