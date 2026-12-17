<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('type')->default('partner');
            $table->string('organization_name')->nullable();
            $table->text('description')->nullable();
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->string('website')->nullable();
            $table->string('referral_code', 32)->unique();
            $table->decimal('commission_rate', 5, 4)->default(0.0500);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('partner_referral_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partner_profiles')->cascadeOnDelete();
            $table->string('path')->nullable();
            $table->string('ip', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->foreignId('partner_id')->nullable()->after('user_id')->constrained('partner_profiles')->nullOnDelete();
            $table->string('referral_code', 32)->nullable()->after('partner_id')->index();
            $table->decimal('partner_commission', 12, 2)->default(0)->after('service_fee');
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('category')->nullable();
            $table->string('location_name');
            $table->string('city')->default('Porto-Novo');
            $table->text('address')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('currency', 3)->default('XOF');
            $table->unsignedInteger('capacity')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status')->default('pending')->index();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status')->default('confirmed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');

        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_id');
            $table->dropColumn(['referral_code', 'partner_commission']);
        });

        Schema::dropIfExists('partner_referral_visits');
        Schema::dropIfExists('partner_profiles');
    }
};
