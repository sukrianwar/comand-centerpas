<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tank_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('plate_number', 30);
            $table->string('driver_name', 150);
            $table->string('company', 150)->nullable();
            $table->string('product_type', 100)->nullable();
            $table->string('seal_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('approval_email', 150)->nullable();
            $table->text('approval_notes')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('inspected_at');
            $table->timestamps();

            $table->index('status');
            $table->index('plate_number');
            $table->index('inspected_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tank_inspections');
    }
};
