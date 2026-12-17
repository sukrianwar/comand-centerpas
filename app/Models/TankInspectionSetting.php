<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TankInspectionSetting extends Model
{
    protected $table = 'tank_inspection_settings';

    protected $fillable = [
        'email_enabled',
        'wa_enabled',
    ];

    protected $casts = [
        'email_enabled' => 'boolean',
        'wa_enabled' => 'boolean',
    ];

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'email_enabled' => true,
                'wa_enabled' => true,
            ]
        );
    }
}
