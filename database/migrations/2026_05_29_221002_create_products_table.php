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
        Schema::create('products', function (Blueprint $table) {
         $table->id();
        $table->string('sku')->unique()->nullable(); // Identificador único do produto na Natura
        $table->string('name');
        $table->string('url')->unique(); // Link direto do produto
        $table->boolean('is_active')->default(true); // Para você poder pausar o monitoramento se quiser
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
