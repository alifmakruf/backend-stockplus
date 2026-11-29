<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class History extends Model
{
    protected $fillable = [
        'type',
        'by',
        'shift',
        'date_label',
        'status',
        'rows',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'rows' => 'array',
        ];
    }
}
