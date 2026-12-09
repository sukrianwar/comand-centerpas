<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->enum('patrol_type', ['indoor', 'perimeter'])
                ->default('indoor')
                ->after('area_code');
        });

        Schema::table('checkpoints', function (Blueprint $table) {
            $table->string('barcode', 100)
                ->nullable()
                ->unique()
                ->after('checkpoint_name');
        });
    }

    public function down(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropColumn('barcode');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('patrol_type');
        });
    }
};
