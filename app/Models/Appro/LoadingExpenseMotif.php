<?php

namespace App\Models\Appro;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class LoadingExpenseMotif extends Model
{
    use HasFactory, Auditable;

    protected $fillable = ['name'];
}
