<?php

namespace App\Models\Sale;

use App\Models\Appro\Loading;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    /** @use HasFactory<\Database\Factories\Sale\ItemFactory> */
    use HasFactory, Auditable;

    protected $fillable = [
        'sale_id',
        'loading_id',
        'product_id',
        'quantity',
        'unit_price',
        'missing',
        'total_price',
    ];

    public function loading(): BelongsTo
    {
        return $this->belongsTo(Loading::class, 'loading_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Exploitation\Product::class, 'product_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }
}
