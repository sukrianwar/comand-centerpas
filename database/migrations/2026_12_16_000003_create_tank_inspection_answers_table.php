<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tank_inspection_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tank_inspection_id')
                ->constrained('tank_inspections')
                ->cascadeOnDelete();
            $table->foreignId('checklist_item_id')
                ->nullable()
                ->constrained('inspection_checklist_items')
                ->nullOnDelete();
            $table->string('item_name', 150);
            $table->enum('result', ['ok', 'not_ok']);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tank_inspection_id', 'checklist_item_id'], 'tank_inspection_answer_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tank_inspection_answers');
    }
};
