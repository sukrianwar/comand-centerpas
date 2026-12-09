<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal operasional menyatukan shift lintas tengah malam ke tanggal
     * saat shift dimulai. Shift 20:00–08:00 yang dimulai 18 Nov mencakup
     * scan 19 Nov pukul 02:00 dan tetap dihitung sebagai 18 Nov.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('patrol_logs', 'operational_date')) {
            Schema::table('patrol_logs', function (Blueprint $table) {
                $table->date('operational_date')->nullable();
                $table->index(['operational_date', 'status'], 'patrol_logs_operational_status_index');
                $table->index(['patrol_schedule_id', 'operational_date'], 'patrol_logs_schedule_operational_index');
            });
        }

        $this->backfill();
    }

    public function down(): void
    {
        if (! Schema::hasColumn('patrol_logs', 'operational_date')) {
            return;
        }

        Schema::table('patrol_logs', function (Blueprint $table) {
            $table->dropIndex('patrol_logs_operational_status_index');
            $table->dropIndex('patrol_logs_schedule_operational_index');
            $table->dropColumn('operational_date');
        });
    }

    private function backfill(): void
    {
        $schedules = DB::table('patrol_schedules')
            ->get(['id', 'start_time', 'end_time'])
            ->keyBy('id');

        DB::table('patrol_logs')
            ->whereNull('operational_date')
            ->orderBy('id')
            ->chunkById(500, function ($logs) use ($schedules) {
                foreach ($logs as $log) {
                    $schedule = $schedules->get($log->patrol_schedule_id);

                    if (! $schedule) {
                        continue;
                    }

                    $scannedAt = Carbon::parse($log->scanned_at);
                    $date = $scannedAt->toDateString();
                    $start = Carbon::parse($date.' '.$schedule->start_time);
                    $end = Carbon::parse($date.' '.$schedule->end_time);

                    if ($end->lessThanOrEqualTo($start) && $scannedAt->lessThanOrEqualTo($end)) {
                        $date = $scannedAt->copy()->subDay()->toDateString();
                    }

                    DB::table('patrol_logs')
                        ->where('id', $log->id)
                        ->update(['operational_date' => $date]);
                }
            });
    }
};
