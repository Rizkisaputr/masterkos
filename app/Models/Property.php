<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'slug',
        'address',
        'province',
        'city',
        'district',
        'village',
        'postal_code',
        'latitude',
        'longitude',
        'phone',
        'email',
        'manager_name',
        'description',
        'cover_image',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_active' => 'boolean',
    ];

    public function buildings()
    {
        return $this->hasMany(Building::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function rentalContracts()
    {
        return $this->hasMany(RentalContract::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function announcements()
    {
        return $this->hasMany(Announcement::class);
    }

    public function boardingRules()
    {
        return $this->hasMany(BoardingRule::class);
    }

    public function prospectiveTenants()
    {
        return $this->hasMany(ProspectiveTenant::class);
    }

    public function meterReadings()
    {
        return $this->hasMany(MeterReading::class);
    }

    public function maintenanceRequests()
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function userLocations()
    {
        return $this->hasMany(UserLocation::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
