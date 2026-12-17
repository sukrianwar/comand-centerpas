<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TankInspectionAnswer extends Model
{
    protected $table = 'tank_inspection_answers';

    protected $fillable = [
        'tank_inspection_id',
        'checklist_item_id',
        'item_name',
        'result',
        'notes',
    ];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(TankInspection::class, 'tank_inspection_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(InspectionChecklistItem::class, 'checklist_item_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(FileStorage::class, 'reference_id')
            ->where('reference_table', 'tank_inspection_answers')
            ->orderBy('id');
    }
}
