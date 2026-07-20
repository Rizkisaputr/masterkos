<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomTransfer extends Model
{
    use HasFactory;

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
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'additional_cost' => 'decimal:2',
        'refund_amount' => 'decimal:2',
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
}
