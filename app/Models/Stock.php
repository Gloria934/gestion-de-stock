<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'article_id',
        'quantity',
        'low_stock_threshold',
    ];

    /**
     * Conversion des attributs vers les types PHP appropriés.
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /**
     * Vérifie si le stock est inférieur à son seuil d'alerte.
     */
    public function isLowStock(): bool
    {
        return $this->quantity < $this->low_stock_threshold;
    }

    /**
     * Filtre les stocks dont la quantité est inférieure au seuil.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn(
            'quantity',
            '<',
            'low_stock_threshold'
        );
    }

    /**
     * Une ligne de stock appartient à un magasin.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Une ligne de stock concerne un article.
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
