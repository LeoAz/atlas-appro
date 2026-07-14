<?php

namespace App\Models\Operation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class DepositStockHistory extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'deposit_id',
        'record_date',
        'total_stock',
        'compartment_stocks',
    ];

    protected $casts = [
        'record_date' => 'date',
        'compartment_stocks' => 'array',
        'total_stock' => 'decimal:2',
    ];

    public function deposit(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }
}
