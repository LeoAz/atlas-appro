<?php

namespace App\Models\Appro;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class LoadingExpense extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'date',
        'motif',
        'unit_price',
        'quantity',
        'amount',
        'loading_id',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'quantity' => 'decimal:2',
    ];

    public function loading(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Loading::class);
    }
}
