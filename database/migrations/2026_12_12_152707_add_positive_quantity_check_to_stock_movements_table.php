<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            CREATE TRIGGER stock_movements_quantity_positive_insert
            BEFORE INSERT ON stock_movements
            FOR EACH ROW
            WHEN NEW.quantity <= 0
            BEGIN
                SELECT RAISE(ABORT, "La quantité du mouvement doit être strictement positive.");
            END;
        ');

        DB::statement('
            CREATE TRIGGER stock_movements_quantity_positive_update
            BEFORE UPDATE OF quantity ON stock_movements
            FOR EACH ROW
            WHEN NEW.quantity <= 0
            BEGIN
                SELECT RAISE(ABORT, "La quantité du mouvement doit être strictement positive.");
            END;
        ');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS stock_movements_quantity_positive_insert');
        DB::statement('DROP TRIGGER IF EXISTS stock_movements_quantity_positive_update');
    }
};
