<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_contract_id',
        'tenant_id',
        'room_id',
        'check_in_at',
        'room_condition',
        'initial_electricity_meter',
        'initial_water_meter',
        'key_quantity',
        'deposit_received',
        'inspection_notes',
        'handled_by',
    ];

    protected $casts = [
        'check_in_at' => 'datetime',
        'initial_electricity_meter' => 'decimal:2',
        'initial_water_meter' => 'decimal:2',
        'key_quantity' => 'integer',
        'deposit_received' => 'decimal:2',
    ];

    public function rentalContract()
    {
        return $this->belongsTo(RentalContract::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function handledBy()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function checkInItems()
    {
        return $this->hasMany(CheckInItem::class);
    }
}
