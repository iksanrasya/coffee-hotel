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
        Schema::create('session_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_session_id')->constrained('sales_sessions')->onDelete('cascade');
            $table->foreignId('menu_id')->constrained('menus')->onDelete('cascade');
            $table->string('menu_name');
            $table->decimal('price', 15, 2);
            $table->integer('initial_stock');
            $table->integer('sold_quantity')->default(0);
            $table->integer('remaining_stock');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('session_menus');
    }
};
