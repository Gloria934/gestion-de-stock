<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Seller extends Model
{
    /**
     * Les attributs pouvant être remplis en masse.
     */
    use HasFactory;
    
    protected $fillable = [
        'store_id',
        'first_name',
        'last_name',
        'email',
        'is_active',
    ];

    /**
     * Conversion des attributs vers les types PHP appropriés.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Un vendeur appartient à un seul magasin.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Un vendeur peut effectuer plusieurs opérations de stock.
     */
    public function stockOperations(): HasMany
    {
        return $this->hasMany(StockOperation::class);
    }
}
