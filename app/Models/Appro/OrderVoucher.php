<?php

namespace App\Models\Appro;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OrderVoucher extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'date',
        'order_id'
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    public static function generateCode(): string
    {
        $prefix = 'BC-' . now()->format('Ym');
        $last = static::where('code', 'like', $prefix . '-%')
            ->orderByDesc('id')
            ->value('code');

        $seq = 1;
        if ($last) {
            $seq = (int) Str::afterLast($last, '-') + 1;
        }
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
