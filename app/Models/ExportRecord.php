<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportRecord extends Model
{
    protected $table = 'exports';

    protected $fillable = [
        'filename',
        'shift',
        'exported_by',
        'user_id',
        'item_count',
        'total_qty',
        'rows',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'item_count' => 'integer',
            'total_qty' => 'integer',
            'rows' => 'array',
        ];
    }
}
