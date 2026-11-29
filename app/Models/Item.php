<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'effect_type',
        'duration',
        'purchasable',
        'daily_purchase_limit',
        'inventory_limit',
    ];
}
