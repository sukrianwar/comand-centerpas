<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel mungkin sudah ada dari deployment sebelumnya; jangan hapus data.
        if (Schema::hasTable('patrol_log_photos')) {
            return;
        }

        Schema::create('patrol_log_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_log_id')
                ->constrained('patrol_logs')
                ->cascadeOnDelete();
            $table->string('photo_path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_log_photos');
    }
};
