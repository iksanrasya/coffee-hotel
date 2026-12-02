<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_session_id')->constrained('sales_sessions')->onDelete('cascade');
            $table->foreignId('session_menu_id')->constrained('session_menus')->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('price', 15, 2); // snapshot price per unit
            $table->decimal('subtotal', 15, 2);
            $table->dateTime('sold_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
