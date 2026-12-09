<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status scan patroli kini hanya "on_time". Data historis "late"
     * dikonversi menjadi selesai sebelum enum dipersempit.
     */
    public function up(): void
    {
        DB::table('patrol_logs')
            ->where('status', 'late')
            ->update(['status' => 'on_time']);

        Schema::table('patrol_logs', function (Blueprint $table) {
            $table->enum('status', ['on_time'])->default('on_time')->change();
        });
    }

    public function down(): void
    {
        Schema::table('patrol_logs', function (Blueprint $table) {
            $table->enum('status', ['on_time', 'late'])->default('on_time')->change();
        });
    }
};
