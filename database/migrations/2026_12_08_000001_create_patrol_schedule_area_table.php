<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_schedule_area', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_schedule_id')->constrained('patrol_schedules')->cascadeOnDelete();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['patrol_schedule_id', 'area_id']);
            $table->index('area_id');
        });

        DB::table('patrol_schedules')
            ->whereNotNull('area_id')
            ->chunkById(500, function ($schedules) {
                $rows = $schedules->map(fn ($schedule) => [
                    'patrol_schedule_id' => $schedule->id,
                    'area_id' => $schedule->area_id,
                    'created_at' => $schedule->created_at ?? now(),
                    'updated_at' => $schedule->updated_at ?? now(),
                ])->all();

                DB::table('patrol_schedule_area')->insertOrIgnore($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_schedule_area');
    }
};
