<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'group',
        'brand',
        'cost',
        'price',
        'stock',
        'is_new',
        'last_imported_at',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'price' => 'integer',
            'stock' => 'integer',
            'is_new' => 'boolean',
            'last_imported_at' => 'datetime',
        ];
    }
}
