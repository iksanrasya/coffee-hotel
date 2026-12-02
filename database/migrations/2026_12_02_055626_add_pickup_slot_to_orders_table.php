<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('pickup_slot', ['first_break', 'second_break'])->nullable()->after('pickup_at');
            $table->dateTime('pickup_at')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('orders')->whereNotNull('pickup_slot')->exists()) {
            throw new RuntimeException('Cannot roll back pickup slots after orders have stored a break selection.');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('pickup_slot');
            $table->dateTime('pickup_at')->nullable(false)->change();
        });
    }
};
