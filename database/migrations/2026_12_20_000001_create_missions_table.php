<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title_fr');
            $table->string('title_en')->nullable();
            $table->string('desc_fr')->nullable();
            $table->string('desc_en')->nullable();
            // Code de LoyaltyEvent compté pour la progression (ex. lesson_completed).
            $table->string('metric');
            $table->unsignedInteger('target')->default(1);
            $table->unsignedInteger('xp_reward')->default(50);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missions');
    }
};
