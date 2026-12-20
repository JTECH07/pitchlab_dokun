<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('glossary_terms', function (Blueprint $table) {
            $table->id();
            $table->string('local_term');
            $table->string('language', 10)->default('fon')->index();
            $table->string('pronunciation')->nullable();
            $table->text('definition_fr');
            $table->text('definition_en')->nullable();
            $table->text('context_fr')->nullable();
            $table->text('context_en')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('example_fr')->nullable();
            $table->string('example_en')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['local_term', 'language']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('glossary_terms');
    }
};
