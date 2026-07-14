<?php

namespace App\Models\Operation;

use App\Models\Exploitation\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    /** @use HasFactory<\Database\Factories\Deposit\InventorieFactory> */
    use HasFactory, Auditable;

    protected $fillable = [
        'code',
        'date_inventory',
        'deposit_id',
        'product_id',
        'virtual_stock',
        'physical_stock',
        'missing',
    ];

    protected $casts = [
        'date_inventory' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($inventory) {
            if (empty($inventory->code)) {
                $latest = static::latest('id')->first();
                $nextId = $latest ? $latest->id + 1 : 1;
                $inventory->code = 'INV-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            }

            // Calcul automatique du manquant
            if ($inventory->virtual_stock !== null && $inventory->physical_stock !== null) {
                $inventory->missing = $inventory->virtual_stock - $inventory->physical_stock;
            }
        });
    }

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
        return \Database\Factories\Deposit\InventorieFactory::new();
    }
}
