<?php

namespace App\Models;

use App\Support\PatrolOccurrence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatrolLog extends Model
{
    protected $table = 'patrol_logs';

    protected $fillable = [
        'client_uuid',
        'patrol_schedule_id',
        'checkpoint_id',
        'user_id',
        'scanned_at',
        'synced_at',
        'is_late_sync',
        'operational_date',
        'photo_path',
        'status',
        'notes',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'synced_at' => 'datetime',
        'is_late_sync' => 'boolean',
        'operational_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (PatrolLog $log) {
            if ($log->operational_date !== null || ! $log->patrol_schedule_id) {
                return;
            }

            $schedule = PatrolSchedule::withTrashed()->find($log->patrol_schedule_id);

            if (! $schedule) {
                return;
            }

            $log->operational_date = PatrolOccurrence::operationalDate(
                $schedule,
                $log->scanned_at ? $log->scanned_at->copy() : now()
            );
        });
    }

    /**
     * Filter log berdasarkan tanggal operasional (tanggal mulai shift).
     */
    public function scopeForOperationalDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('operational_date', $date);
    }

    // ─── Relasi ───────────────────────────────────────────────────────────────

    public function patrolSchedule(): BelongsTo
    {
        return $this->belongsTo(PatrolSchedule::class, 'patrol_schedule_id');
    }

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class, 'checkpoint_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PatrolLogPhoto::class, 'patrol_log_id')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
