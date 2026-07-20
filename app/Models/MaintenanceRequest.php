<?php

namespace App\Models;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'request_number',
        'property_id',
        'room_id',
        'tenant_id',
        'category',
        'title',
        'description',
        'priority',
        'status',
        'reported_at',
        'scheduled_at',
        'started_at',
        'completed_at',
        'assigned_to',
        'estimated_cost',
        'actual_cost',
        'resolution',
        'created_by',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'priority' => MaintenancePriority::class,
        'status' => MaintenanceStatus::class,
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function maintenanceAttachments()
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }
}
