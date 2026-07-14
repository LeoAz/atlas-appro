<?php

namespace App\Models\Appro;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageVoucher extends Model
{
    /** @use HasFactory<\Database\Factories\Appro\StorageVoucherFactory> */
    use HasFactory, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'storage_id',
        'date_voucher',
    ];

    protected $casts = [
        'date_voucher' => 'datetime',
    ];

    public function storage(): BelongsTo
    {
        return $this->belongsTo(Storage::class, 'storage_id');
    }
}
