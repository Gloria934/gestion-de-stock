<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    /**
     * Les attributs pouvant être remplis en masse.
     */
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
