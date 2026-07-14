<?php

namespace App\Models\Appro;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class LoadingCity extends Model
{
    use Auditable;
    protected $fillable = [
        'loading_id',
        'name',
        'date',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function loading(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Loading::class, 'loading_id');
    }
}
