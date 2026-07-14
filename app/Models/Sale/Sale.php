<?php

namespace App\Models\Sale;

use App\Models\Exploitation\Client;
use App\Models\Exploitation\Product;
use App\Models\Operation\Deposit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    /** @use HasFactory<\Database\Factories\Sale\SaleFactory> */
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'type',
        'sale_date',
        'quantity',
        'unit_price',
        'sale_total',
        'payment',
        'sale_remaining',
        'sale_status',
        'client_id',
        'deposit_id',
        'product_id',
    ];

    protected $casts = [
        'sale_date' => 'datetime',
    ];

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'deposit_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'sale_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'sale_id');
    }
}
