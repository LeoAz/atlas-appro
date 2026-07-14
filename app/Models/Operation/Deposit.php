<?php

namespace App\Models\Operation;

use App\Models\Appro\Loading;
use App\Models\Appro\Purchase;
use App\Models\Appro\Storage;
use App\Models\Exploitation\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Deposit extends Model
{
    /** @use HasFactory<\Database\Factories\Deposit\DepositFactory> */
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'code',
        'name',
        'capacity',
        'is_stokage',
        'provider_id',
        'city',
    ];

    protected $casts = [
        'is_stokage' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($deposit) {
            if (empty($deposit->code)) {
                $latest = static::latest('id')->first();
                $nextId = $latest ? $latest->id + 1 : 1;
                $deposit->code = 'DP-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
            }
        });
    }

    protected static function newFactory(): Factory
    {
        return \Database\Factories\Deposit\DepositFactory::new();
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    public function compartments(): HasMany
    {
        return $this->hasMany(Compartement::class, 'deposit_id');
    }

    public function storages(): HasMany
    {
        return $this->hasMany(Storage::class, 'deposit_id');
    }

    public function loadings(): HasMany
    {
        return $this->hasMany(Loading::class, 'deposit_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'deposit_id');
    }

    public function stockHistories(): HasMany
    {
        return $this->hasMany(DepositStockHistory::class);
    }

    public function updateStockHistory(?string $date = null): DepositStockHistory
    {
        $date = $date ?? now()->toDateString();
        $compartments = $this->compartments()->get();
        $totalStock = $compartments->sum('quantity');

        $details = $compartments->map(function ($c) {
            return [
                'compartment_id' => $c->id,
                'name' => $c->name,
                'product_id' => $c->product_id,
                'product_name' => $c->product?->name,
                'quantity' => $c->quantity,
            ];
        })->toArray();

        return $this->stockHistories()->updateOrCreate(
            ['record_date' => $date],
            [
                'total_stock' => $totalStock,
                'compartment_stocks' => $details,
            ]
        );
    }
}
