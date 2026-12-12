<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockMovement extends Model
{
    /**
     * Les attributs pouvant être remplis en masse.
     */
    use HasFactory;
    
    protected $fillable = [
        'operation_id',
        'store_id',
        'article_id',
        'type',
        'quantity',
        'stock_after',
    ];

    /**
     * Conversion des attributs vers les types PHP appropriés.
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_after' => 'integer',
            'type' => StockMovementType::class,
        ];
    }

    /**
     * Un mouvement appartient à une opération.
     */
    public function stockOperation(): BelongsTo
    {
        return $this->belongsTo(
            StockOperation::class,
            'operation_id'
        );
    }

    /**
     * Un mouvement concerne un magasin.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Un mouvement concerne un article.
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

}
