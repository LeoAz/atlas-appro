<?php

namespace App\Models\Appro;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PurchaseVoucher extends Model
{
    /** @use HasFactory<\Database\Factories\Appro\PurchaseVoucherFactory> */
    use HasFactory, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'date',
        'purchase_id'
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    public static function generateCode(): string
    {
        $prefix = 'BA-' . now()->format('Ym');
        $last = static::where('code', 'like', $prefix . '-%')
            ->orderByDesc('id')
            ->value('code');

        $seq = 1;
        if ($last) {
            $seq = (int) Str::afterLast($last, '-') + 1;
        }
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }
}
