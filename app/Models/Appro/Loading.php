<?php

namespace App\Models\Appro;

use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use App\Models\Exploitation\Vehicle;
use App\Models\Operation\Deposit;
use App\Models\Sale\Item;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Loading extends Model
{
    /** @use HasFactory<\Database\Factories\Appro\LoadingFactory> */
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'date_loading',
        'destination',
        'status',
        'quantity',
        'is_closed',
        'vehicle_id',
        'deposit_id',
        'product_id',
        'provider_id',
    ];

    protected $casts = [
        'date_loading' => 'datetime',
        'is_closed' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function storages(): HasMany
    {
        return $this->hasMany(Storage::class, 'loading_id');
    }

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

    public function cities(): HasMany
    {
        return $this->hasMany(LoadingCity::class, 'loading_id');
    }

    public function lastCity(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(LoadingCity::class, 'loading_id')->latestOfMany('date');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'loading_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(LoadingExpense::class, 'loading_id');
    }

    public function getTransportExpenseAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', 'Transport')->sum('amount') ?? 0);
    }

    public function getDroitDouaneExpenseAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', 'Droit douane')->sum('amount') ?? 0);
    }

    public function getFraisPassageExpenseAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', 'Frais passage')->sum('amount') ?? 0);
    }

    public function getFraisTransitExpenseAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', 'Frais transit')->sum('amount') ?? 0);
    }

    public function getAutreChargeExpenseAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', 'Autre charge')->sum('amount') ?? 0);
    }

    public function getPrixDepotExpenseAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', 'Prix depot')->sum('amount') ?? 0);
    }

    public function getPurchasePriceAttribute(): float
    {
        // On suppose que le prix d'achat est celui du produit au moment du chargement
        // ou on pourrait chercher un achat correspondant. Ici on va prendre le prix unitaire du produit.
        return (float) ($this->product?->unit_price ?? 0);
    }

    public function getTotalPurchaseAmountAttribute(): float
    {
        return $this->prix_depot_expense;
    }

    public function getTotalExpensesAttribute(): float
    {
        return (float) ($this->expenses()->where('motif', '!=', 'Prix depot')->sum('amount') ?? 0);
    }

    public function getTotalSaleAttribute(): float
    {
        return (float) ($this->items()->sum('total_price') ?? 0);
    }

    public function getMarginAttribute(): float
    {
        return (float) $this->total_sale - ($this->total_purchase_amount + $this->total_expenses);
    }

    public function getIsProfitableAttribute()
    {
        return $this->margin >= 0;
    }

    public function getRemainingQuantityAttribute(): float
    {
        return (float) $this->quantity - (float) $this->items()->sum('quantity');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($loading) {
            $loading->uuid = Str::uuid()->toString();
            if (empty($loading->code)) {
                $latest = static::latest('id')->first();
                $nextId = $latest ? $latest->id + 1 : 1;
                $loading->code = 'CHRGMT-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
            }
        });
    }
}
