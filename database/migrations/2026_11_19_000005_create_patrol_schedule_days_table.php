<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_schedule_id')
                ->constrained('patrol_schedules')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->timestamps();

            $table->unique(
                ['patrol_schedule_id', 'day_of_week'],
                'patrol_schedule_days_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_schedule_days');
    }
};
