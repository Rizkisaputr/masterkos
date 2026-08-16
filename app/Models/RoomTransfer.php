<?php

namespace App\Models;

use App\Enums\RoomTransferStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomTransfer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'rental_contract_id',
        'previous_room_id',
        'new_room_id',
        'transfer_date',
        'additional_cost',
        'refund_amount',
        'reason',
        'notes',
        'created_by',
        'status',
        'approved_by',
        'approved_at',
        'updated_by',
    ];

    protected $casts = [
        'transfer_date' => 'date:Y-m-d',
        'additional_cost' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'status' => RoomTransferStatus::class,
        'approved_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function rentalContract()
    {
        return $this->belongsTo(RentalContract::class);
    }

    public function previousRoom()
    {
        return $this->belongsTo(Room::class, 'previous_room_id');
    }

    public function newRoom()
    {
        return $this->belongsTo(Room::class, 'new_room_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fromRoom()
    {
        return $this->previousRoom();
    }

    public function toRoom()
    {
        return $this->newRoom();
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
