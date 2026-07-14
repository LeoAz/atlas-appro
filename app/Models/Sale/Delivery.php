<?php

namespace App\Models\Sale;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    /** @use HasFactory<\Database\Factories\Sale\DeliveryFactory> */
    use HasFactory, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'date_delivery',
        'vehicle',
        'product',
        'customer',
        'quantity',
        'delivery_quantity',
        'missing',
        'description',
        'item_id',
    ];

    protected $casts = [
        'date_delivery' => 'datetime',
    ];

    public function item():BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
