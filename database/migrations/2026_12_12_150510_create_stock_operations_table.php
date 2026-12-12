<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_operations', function (Blueprint $table) {
            // Identifiant UUID de l'opération
            $table->uuid('id')->primary();

            // Type d'opération
            $table->string('type');

            // Vendeur responsable, facultatif
            $table->foreignId('seller_id')
                ->nullable()
                ->constrained('sellers')
                ->restrictOnDelete();

            // Motif ou précision complémentaire
            $table->string('reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_operations');
    }
};
