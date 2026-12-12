<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Store extends Model
{
    /**
     * Les attributs pouvant être remplis en masse.
     */
    use HasFactory;
    
    protected $fillable = [
        'code',
        'name',
        'address',
    ];

    /**
     * Un magasin possède plusieurs vendeurs.
     */
    public function sellers(): HasMany
    {
        return $this->hasMany(Seller::class);
    }

    /**
     * Un magasin possède plusieurs lignes de stock.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Un magasin peut avoir plusieurs mouvements de stock.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
