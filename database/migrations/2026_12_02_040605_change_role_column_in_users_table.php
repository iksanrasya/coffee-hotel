<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNotIn('role', ['admin', 'cashier', 'buyer'])
            ->orWhereNull('role')
            ->update(['role' => 'buyer']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'cashier', 'buyer'])
                ->default('buyer')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('buyer')->change();
        });
    }
};
