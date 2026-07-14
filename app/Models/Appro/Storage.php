<?php

namespace App\Models\Appro;

use App\Models\Operation\Deposit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Storage extends Model
{
    /** @use HasFactory<\Database\Factories\Appro\StorageFactory> */
    use HasFactory, Auditable;

    protected $fillable = [
        'storage_date',
        'quantity',
        'remaining_quantity',
        'loading_id',
        'status',
        'deposit_id',
    ];

    protected $casts = [
        'storage_date' => 'datetime',
    ];

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'deposit_id');
    }

    public function loading(): BelongsTo
    {
        return $this->belongsTo(Loading::class, 'loading_id');
    }

    public function voucher(): HasOne
    {
        return $this->hasOne(StorageVoucher::class, 'storage_id');
    }
}
