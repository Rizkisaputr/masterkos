<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\LateFeeType;
use App\Enums\RentalCycle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RentalContract extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'contract_number',
        'tenant_id',
        'property_id',
        'room_id',
        'reservation_id',
        'start_date',
        'end_date',
        'rental_cycle',
        'rental_duration',
        'rental_price',
        'deposit_amount',
        'administration_fee',
        'due_day',
        'billing_anchor_date',
        'billing_interval_months',
        'next_due_date',
        'late_fee_type',
        'late_fee_amount',
        'status',
        'contract_file',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'approved_at' => 'datetime',
        'rental_duration' => 'integer',
        'rental_price' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'administration_fee' => 'decimal:2',
        'due_day' => 'integer',
        'billing_anchor_date' => 'date:Y-m-d',
        'billing_interval_months' => 'integer',
        'next_due_date' => 'date:Y-m-d',
        'late_fee_amount' => 'decimal:2',
        'status' => ContractStatus::class,
        'rental_cycle' => RentalCycle::class,
        'late_fee_type' => LateFeeType::class,
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function contractExtensions()
    {
        return $this->hasMany(ContractExtension::class);
    }

    public function roomTransfers()
    {
        return $this->hasMany(RoomTransfer::class);
    }

    public function checkIn()
    {
        return $this->hasOne(CheckIn::class);
    }

    public function checkOut()
    {
        return $this->hasOne(CheckOut::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function deposits()
    {
        return $this->hasMany(Deposit::class);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring]);
    }
}
