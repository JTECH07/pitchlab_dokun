<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->foreignId('artisan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('savoir_faire_id')->nullable()->constrained('savoir_faires')->nullOnDelete();
            $table->string('language', 10)->default('fr');
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('story_scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->string('title')->nullable();
            $table->text('narrative');
            $table->string('image_path')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('local_word')->nullable();
            $table->string('local_translation')->nullable();
            $table->string('quiz_question')->nullable();
            $table->json('quiz_options')->nullable();
            $table->string('quiz_answer')->nullable();
            $table->timestamps();

            $table->index(['story_id', 'position']);
        });

        Schema::create('story_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['story_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_progress');
        Schema::dropIfExists('story_scenes');
        Schema::dropIfExists('stories');
    }
};
