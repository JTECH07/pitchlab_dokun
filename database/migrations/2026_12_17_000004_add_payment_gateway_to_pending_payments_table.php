<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('pending_payments', 'payment_gateway')) {
            return;
        }

        Schema::table('pending_payments', function (Blueprint $table) {
            $table->string('payment_gateway', 40)->nullable()->after('reference');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('pending_payments', 'payment_gateway')) {
            return;
        }

        Schema::table('pending_payments', function (Blueprint $table) {
            $table->dropColumn('payment_gateway');
        });
    }
};
