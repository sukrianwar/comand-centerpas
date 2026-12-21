<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TankInspection extends Model
{
    protected $table = 'tank_inspections';

    public const STATUSES = [
        'pending' => 'Menunggu Approval',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    public const RESULTS = [
        'ok' => 'Sesuai',
        'not_ok' => 'Tidak Sesuai',
    ];

    protected $fillable = [
        'client_uuid',
        'user_id',
        'plate_number',
        'driver_name',
        'company',
        'notes',
        'status',
        'approval_email',
        'approval_notes',
        'approved_at',
        'inspected_at',
        'synced_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'inspected_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(TankInspectionAnswer::class, 'tank_inspection_id')->orderBy('id');
    }

    public function code(): string
    {
        return '#TNK-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
