<?php

namespace App\Models\Appro;

use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use App\Models\Operation\Deposit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Purchase extends Model
{
    /** @use HasFactory<\Database\Factories\Appro\PurchaseFactory> */
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'date_purchase',
        'quantity',
        'unit_price',
        'total_price',
        'deposit_id',
        'product_id',
        'provider_id',
    ];

    protected $casts = [
        'date_purchase' => 'datetime',
    ];

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'deposit_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
    public function voucher(): HasOne
    {
        return $this->hasOne(PurchaseVoucher::class, 'purchase_id');
    }
}
