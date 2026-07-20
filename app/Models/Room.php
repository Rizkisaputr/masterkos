<?php

namespace App\Models;

use App\Enums\RoomCondition;
use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'property_id',
        'building_id',
        'floor_id',
        'room_type_id',
        'code',
        'room_number',
        'name',
        'size',
        'capacity',
        'current_price',
        'deposit_amount',
        'status',
        'condition',
        'description',
        'is_active',
    ];

    protected $casts = [
        'size' => 'decimal:2',
        'capacity' => 'integer',
        'current_price' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'status' => RoomStatus::class,
        'condition' => RoomCondition::class,
        'is_active' => 'boolean',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function roomFacilities()
    {
        return $this->hasMany(RoomFacility::class);
    }

    public function roomImages()
    {
        return $this->hasMany(RoomImage::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function rentalContracts()
    {
        return $this->hasMany(RentalContract::class);
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function checkOuts()
    {
        return $this->hasMany(CheckOut::class);
    }

    public function meterReadings()
    {
        return $this->hasMany(MeterReading::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function maintenanceRequests()
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function previousRoomTransfers()
    {
        return $this->hasMany(RoomTransfer::class, 'previous_room_id');
    }

    public function newRoomTransfers()
    {
        return $this->hasMany(RoomTransfer::class, 'new_room_id');
    }

    public function scopeAccessibleBy($query, $user)
    {
        return $query->whereIn('property_id', function ($q) use ($user) {
            $q->select('property_id')
                ->from('user_locations')
                ->where('user_id', $user->id);
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
