<?php

namespace App\Models\Appro;

use App\Models\Exploitation\Provider;
use App\Models\Exploitation\Vehicle;
use App\Models\Operation\Deposit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Removal extends Model
{
    /** @use HasFactory<\Database\Factories\Appro\RemovalFactory> */
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'uuid',
        'code',
        'date_removal',
        'sale_id',
        'loading_id',
    ];

    protected $casts = [
        'date_removal' => 'datetime',
    ];

    public function loading(): BelongsTo
    {
        return $this->belongsTo(Loading::class, 'loading_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($removal) {
            $removal->uuid = Str::uuid()->toString();
            if (empty($removal->code)) {
                $latest = static::latest('id')->first();
                $nextId = $latest ? $latest->id + 1 : 1;
                $removal->code = 'BC-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
