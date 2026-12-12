<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // Opération à laquelle appartient le mouvement
            $table->foreignUuid('operation_id')
                ->constrained('stock_operations')
                ->restrictOnDelete();

            // Magasin concerné
            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            // Article concerné
            $table->foreignId('article_id')
                ->constrained('articles')
                ->restrictOnDelete();

            // Sens du mouvement : in ou out
            $table->string('type');

            // Quantité déplacée
            $table->unsignedInteger('quantity');

            // Quantité restante après le mouvement
            $table->unsignedInteger('stock_after');

            $table->timestamps();

            // Facilite la consultation de l'historique
            $table->index(['store_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
