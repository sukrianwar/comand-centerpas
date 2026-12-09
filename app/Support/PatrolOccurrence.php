<?php

namespace App\Support;

use App\Models\PatrolSchedule;
use Carbon\Carbon;

/**
 * Menentukan window occurrence (satu kali pelaksanaan) sebuah jadwal patroli.
 *
 * Shift lintas tengah malam (end_time <= start_time) dianggap milik tanggal
 * saat shift dimulai. Contoh shift 20:00–08:00:
 * - pukul 02:00 masih bagian occurrence kemarin 20:00;
 * - pukul 10:15 adalah occurrence hari ini 20:00 (belum mulai);
 * - pukul 21:00 adalah occurrence hari ini 20:00 (sedang berjalan).
 */
class PatrolOccurrence
{
    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function window(PatrolSchedule $schedule, ?Carbon $at = null): array
    {
        $at = ($at ?? Carbon::now())->copy();
        $start = $at->copy()->startOfDay()->setTimeFromTimeString($schedule->start_time);
        $end = $at->copy()->startOfDay()->setTimeFromTimeString($schedule->end_time);

        if (self::isOvernight($schedule)) {
            if ($at->lessThanOrEqualTo($end)) {
                // Dini hari: occurrence dimulai kemarin malam.
                $start->subDay();
            } else {
                // Malam ini (atau occurrence berikutnya pada siang hari).
                $end->addDay();
            }
        }

        return [$start, $end];
    }

    /**
     * Window occurrence yang dimulai pada tanggal tertentu.
     *
     * Berbeda dari window(), tanggal acuan selalu menjadi tanggal mulai
     * sehingga aman dipakai untuk rekap historis shift lintas tengah malam.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function windowForDate(PatrolSchedule $schedule, Carbon|string $date): array
    {
        $day = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);

        $start = $day->copy()->startOfDay()->setTimeFromTimeString($schedule->start_time);
        $end = $day->copy()->startOfDay()->setTimeFromTimeString($schedule->end_time);

        if (self::isOvernight($schedule)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    public static function isOvernight(PatrolSchedule $schedule): bool
    {
        return $schedule->end_time <= $schedule->start_time;
    }

    public static function operationalDate(PatrolSchedule $schedule, ?Carbon $at = null): string
    {
        return self::window($schedule, $at)[0]->toDateString();
    }

    public static function isActive(PatrolSchedule $schedule, ?Carbon $at = null): bool
    {
        $at = $at ?? Carbon::now();
        [$start, $end] = self::window($schedule, $at);

        return $at->betweenIncluded($start, $end);
    }

    public static function hasEnded(PatrolSchedule $schedule, ?Carbon $at = null): bool
    {
        $at = $at ?? Carbon::now();
        [, $end] = self::window($schedule, $at);

        return $at->greaterThan($end);
    }
}
