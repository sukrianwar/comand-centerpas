<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tank_inspections', function (Blueprint $table) {
            $table->dropColumn(['product_type', 'seal_number']);
        });
    }

    public function down(): void
    {
        Schema::table('tank_inspections', function (Blueprint $table) {
            $table->string('product_type', 100)->nullable()->after('company');
            $table->string('seal_number', 100)->nullable()->after('product_type');
        });
    }
};
