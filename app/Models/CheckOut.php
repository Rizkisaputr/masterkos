<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckOut extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_contract_id',
        'tenant_id',
        'room_id',
        'check_out_at',
        'room_condition',
        'final_electricity_meter',
        'final_water_meter',
        'damage_cost',
        'unpaid_bill_amount',
        'deposit_amount',
        'deposit_deduction',
        'deposit_refund',
        'inspection_notes',
        'handled_by',
    ];

    protected $casts = [
        'check_out_at' => 'datetime',
        'final_electricity_meter' => 'decimal:2',
        'final_water_meter' => 'decimal:2',
        'damage_cost' => 'decimal:2',
        'unpaid_bill_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'deposit_deduction' => 'decimal:2',
        'deposit_refund' => 'decimal:2',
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

    public function checkOutItems()
    {
        return $this->hasMany(CheckOutItem::class);
    }
}
