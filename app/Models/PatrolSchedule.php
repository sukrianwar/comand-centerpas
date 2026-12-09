<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatrolSchedule extends Model
{
    use SoftDeletes;

    protected $table = 'patrol_schedules';

    protected $fillable = [
        'schedule_name',
        'area_id',
        'shift_id',
        'round_number',
        'start_time',
        'end_time',
        'status',
    ];

    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $casts = [
        'round_number' => 'integer',
    ];

    // ─── Relasi ──────────────────────────────────────────────────────────────

    /**
     * Area tempat patroli berlangsung (area utama/legacy).
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    /**
     * Semua area yang menjadi cakupan jadwal patroli ini.
     */
    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(
            Area::class,
            'patrol_schedule_area',
            'patrol_schedule_id',
            'area_id'
        )->withTimestamps();
    }

    /**
     * Nama seluruh area jadwal, digabung dengan koma.
     */
    public function getAreaNamesAttribute(): string
    {
        $areas = $this->relationLoaded('areas') ? $this->areas : $this->areas()->get();

        if ($areas->isEmpty() && $this->area) {
            $areas = collect([$this->area]);
        }

        return $areas->pluck('area_name')->filter()->implode(', ')
            ?: ($this->area?->area_name ?? '-');
    }

    /**
     * Apakah jadwal ini memakai alur perimeter (scan QR Code).
     */
    public function isPerimeter(): bool
    {
        $areas = $this->relationLoaded('areas') ? $this->areas : $this->areas()->get();

        if ($areas->isEmpty() && $this->area) {
            $areas = collect([$this->area]);
        }

        return $areas->isNotEmpty() && $areas->every(fn (Area $area) => $area->isPerimeter());
    }

    /**
     * Master shift yang dipakai jadwal ini.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    /**
     * Alias relasi shift. Kolom legacy `shift` membuat $schedule->shift
     * mengembalikan nilai kolom, bukan objek relasi.
     */
    public function shiftMaster(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    /**
     * Hari khusus jadwal. Tidak ada baris berarti berlaku setiap hari.
     */
    public function days(): HasMany
    {
        return $this->hasMany(PatrolScheduleDay::class, 'patrol_schedule_id')
            ->orderBy('day_of_week');
    }

    /**
     * Apakah jadwal berlaku pada tanggal tertentu.
     */
    public function appliesOnDate(Carbon|string $date): bool
    {
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);
        $days = $this->relationLoaded('days') ? $this->days : $this->days()->get();

        return $days->isEmpty()
            || $days->contains('day_of_week', $date->dayOfWeekIso);
    }

    /**
     * Filter jadwal yang berlaku pada tanggal/hari tertentu.
     */
    public function scopeRunsOn($query, Carbon|string|int $dateOrDay)
    {
        $day = $dateOrDay instanceof Carbon
            ? $dateOrDay->dayOfWeekIso
            : (is_int($dateOrDay) ? $dateOrDay : Carbon::parse($dateOrDay)->dayOfWeekIso);

        return $query->where(function ($query) use ($day) {
            $query->whereDoesntHave('days')
                ->orWhereHas('days', fn ($query) => $query->where('day_of_week', $day));
        });
    }

    public function getDaysLabelAttribute(): string
    {
        $days = $this->relationLoaded('days')
            ? $this->days
            : $this->days()->get();

        if ($days->isEmpty()) {
            return 'Setiap hari';
        }

        return $days
            ->pluck('day_of_week')
            ->filter(fn ($day) => isset(self::DAYS[$day]))
            ->sort()
            ->map(fn ($day) => self::DAYS[$day])
            ->implode(', ');
    }

    /**
     * Daftar checkpoint dalam jadwal patroli ini,
     * diurutkan berdasarkan sequence_number di tabel pivot.
     */
    public function checkpoints(): BelongsToMany
    {
        return $this->belongsToMany(
            Checkpoint::class,
            'patrol_schedule_checkpoints',
            'patrol_schedule_id',
            'checkpoint_id'
        )
            ->withPivot('sequence_number')
            ->orderByPivot('sequence_number', 'asc')
            ->withTimestamps();
    }

    // ─── Scope Jadwal Aktif ───────────────────────────────────────────────────

    /**
     * Jadwal yang sedang aktif saat ini:
     * - Status 'ongoing': SELALU aktif (tanpa batas jam) — admin menyalakan
     *   jadwal secara manual via edit status.
     * - Status 'scheduled': aktif hanya jika waktu sekarang berada di antara
     *   start_time dan end_time — termasuk shift malam lintas tengah malam.
     */
    public function scopeActiveNow($query, ?Carbon $now = null)
    {
        $now ??= Carbon::now();
        $time = $now->format('H:i:s');

        return $query->runsOn($now)->where(function ($q) use ($time) {
            // Status 'ongoing': selalu aktif
            $q->where('status', 'ongoing')
              // Status 'scheduled': aktif hanya dalam window jam
                ->orWhere(function ($q2) use ($time) {
                    $q2->where('status', 'scheduled')
                        ->where(function ($q3) use ($time) {
                            // Kasus normal (start <= end): now di antara start dan end
                            $q3->whereRaw('start_time <= end_time')
                                ->whereTime('start_time', '<=', $time)
                                ->whereTime('end_time', '>=', $time)
                               // Kasus lintas tengah malam (end < start): now >= start ATAU now <= end
                                ->orWhere(function ($q4) use ($time) {
                                    $q4->whereRaw('end_time < start_time')
                                        ->where(function ($q5) use ($time) {
                                            $q5->whereTime('start_time', '<=', $time)
                                                ->orWhereTime('end_time', '>=', $time);
                                        });
                                });
                        });
                });
        });
    }
}
