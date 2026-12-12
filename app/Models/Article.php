<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Article extends Model
{
    /**
     * Les attributs pouvant être remplis en masse.
     */
    use HasFactory;
    
    protected $fillable = [
        'sku',
        'name',
        'description',
        'price',
    ];

    /**
     * Conversion des attributs vers les types PHP appropriés.
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    /**
     * Un article peut être présent dans plusieurs stocks.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Un article peut être concerné par plusieurs mouvements de stock.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
