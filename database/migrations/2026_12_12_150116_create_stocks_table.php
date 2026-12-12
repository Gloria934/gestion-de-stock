<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();

            // Magasin concerné
            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            // Article concerné
            $table->foreignId('article_id')
                ->constrained('articles')
                ->restrictOnDelete();

            // Quantité disponible
            $table->unsignedInteger('quantity')->default(0);

            // Seuil d'alerte de stock faible
            $table->unsignedInteger('low_stock_threshold')->default(0);

            $table->timestamps();

            // Un seul enregistrement par couple magasin/article
            $table->unique(['store_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
