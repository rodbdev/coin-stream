<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bitcoin_prices', function (Blueprint $table) {
            $table->id();
            $table->decimal('price', 20, 8)->nullable();
            $table->string('currency', 10)->default('USD');
            $table->string('source', 50)->nullable(); 
            $table->timestamps();
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bitcoin_prices');
    }
};