<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkspaceSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function getAllMap(): array
    {
        $rows = static::query()->pluck('value', 'key')->toArray();

        return [
            'driveFolderUrl' => $rows['driveFolderUrl'] ?? '',
            'apiEndpoint' => $rows['apiEndpoint'] ?? '',
            'lastImportAt' => $rows['lastImportAt'] ?? '',
            'lastImportFilename' => $rows['lastImportFilename'] ?? '',
            'lastImportCount' => (int) ($rows['lastImportCount'] ?? 0),
        ];
    }

    public static function putMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
    }
}
