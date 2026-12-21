<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveFileStatus extends Model
{
    protected $fillable = [
        'google_drive_file_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
