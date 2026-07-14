<?php

namespace App\Models\Administration;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class Organisation extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'name',
        'address',
        'logo',
        'acronym',
        'nif',
        'tel',
        'fax',
        'cell',
        'bp',
        'email',
    ];
}
