<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\StockOperationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockOperation extends Model
{
    use HasFactory, HasUuids;

    /**
     * La clé primaire est un UUID et non un entier auto-incrémenté.
     */
    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * Les attributs pouvant être remplis en masse.
     */
    protected $fillable = [
        'type',
        'seller_id',
        'reason',
    ];

    /**
     * Une opération peut être effectuée par un vendeur.
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /**
     * Une opération peut générer plusieurs mouvements de stock.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'operation_id');
    }

    /**
 * Conversion des attributs vers les types PHP appropriés.
 */
    protected function casts(): array
    {
        return [
            'type' => StockOperationType::class,
        ];
    }
}
