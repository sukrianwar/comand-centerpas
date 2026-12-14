<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FileStorage extends Model
{
    protected $table = 'file_storage';

    public $timestamps = false;

    protected $fillable = [
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'uploaded_by',
        'reference_table',
        'reference_id',
        'taken_at',
        'taken_lat',
        'taken_lng',
        'retention_until',
    ];

    protected $casts = [
        'taken_at' => 'datetime',
        'taken_lat' => 'decimal:7',
        'taken_lng' => 'decimal:7',
        'retention_until' => 'date',
    ];
}
