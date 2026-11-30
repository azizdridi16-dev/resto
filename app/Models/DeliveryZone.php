<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = ['name', 'description', 'fee', 'min_order', 'active'];

    protected $casts = [
        'fee' => 'float',
        'min_order' => 'float',
        'active' => 'boolean',
    ];
}
