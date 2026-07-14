<?php

namespace App\Models\Operation;

use App\Models\Exploitation\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Compartement extends Model
{
    /** @use HasFactory<\Database\Factories\Deposit\CompartementFactory> */
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'name',
        'quantity',
        'product_id',
        'deposit_id',
    ];

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'deposit_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    protected static function newFactory(): Factory
    {
        return \Database\Factories\Deposit\CompartementFactory::new();
    }
}
