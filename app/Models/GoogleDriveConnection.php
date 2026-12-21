<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleDriveConnection extends Model
{
    protected $hidden = [
        'refresh_token',
    ];

    protected $fillable = [
        'refresh_token',
        'connected_by',
    ];

    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
        ];
    }
}
