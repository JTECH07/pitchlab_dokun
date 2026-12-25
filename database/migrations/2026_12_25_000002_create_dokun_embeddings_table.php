<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Store applicatif (JSON) en attendant pgvector : la recherche cosinus
        // est calculée côté PHP, suffisante pour un corpus de cette taille.
        Schema::create('dokun_embeddings', function (Blueprint $table) {
            $table->id();
            $table->string('source_type')->index();
            $table->unsignedBigInteger('source_id')->index();
            $table->unsignedSmallInteger('chunk_index')->default(0);
            $table->string('title')->nullable();
            $table->text('content');
            $table->string('content_hash', 64);
            $table->json('embedding');
            $table->string('embedding_provider');
            $table->string('embedding_model');
            $table->timestamps();

            $table->unique(['source_type', 'source_id', 'chunk_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokun_embeddings');
    }
};
