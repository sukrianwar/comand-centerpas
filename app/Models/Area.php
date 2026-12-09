<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Area extends Model
{
    use SoftDeletes;

    protected $table = 'areas';

    public const PATROL_TYPES = [
        'indoor' => 'Indoor',
        'perimeter' => 'Perimeter Luar',
    ];

    protected $fillable = [
        'area_name',
        'area_code',
        'patrol_type',
        'description',
    ];

    public function isPerimeter(): bool
    {
        return $this->patrol_type === 'perimeter';
    }

    // ─── Relasi ──────────────────────────────────────────────────────────────

    /**
     * Semua jadwal patroli yang berlangsung di area ini.
     */
    public function patrolSchedules(): BelongsToMany
    {
        return $this->belongsToMany(
            PatrolSchedule::class,
            'patrol_schedule_area',
            'area_id',
            'patrol_schedule_id'
        )->withTimestamps();
    }

    /**
     * Semua checkpoint yang berada di area ini.
     */
    public function checkpoints(): HasMany
    {
        return $this->hasMany(Checkpoint::class, 'area_id');
    }
}
