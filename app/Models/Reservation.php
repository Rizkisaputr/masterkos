<?php

namespace App\Models;

use App\Enums\RentalCycle;
use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'reservation_number',
        'prospective_tenant_id',
        'property_id',
        'room_id',
        'planned_check_in_date',
        'planned_check_out_date',
        'rental_cycle',
        'rental_duration',
        'rental_price',
        'down_payment',
        'deposit_amount',
        'payment_deadline',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'planned_check_in_date' => 'date:Y-m-d',
        'planned_check_out_date' => 'date:Y-m-d',
        'payment_deadline' => 'datetime',
        'rental_duration' => 'integer',
        'rental_price' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'status' => ReservationStatus::class,
        'rental_cycle' => RentalCycle::class,
    ];

    public function prospectiveTenant()
    {
        return $this->belongsTo(ProspectiveTenant::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rentalContract()
    {
        return $this->hasOne(RentalContract::class);
    }
}
