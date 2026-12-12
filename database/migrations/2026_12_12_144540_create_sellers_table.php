
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();

            /* Relation avec le magasin (clé étrangère et
            contrainte de suppression en cascade)*/
            
            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            // Informations du vendeur
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();

            // Statut du vendeur
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
