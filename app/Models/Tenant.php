<?php

namespace App\Models;

use App\Enums\HistoricalMoveInDatePrecision;
use App\Enums\PortalAccessStatus;
use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'company_id',
        'tenant_number',
        'name',
        'identity_number',
        'identity_card_image',
        'profile_photo',
        'birth_place',
        'birth_date',
        'historical_move_in_date',
        'historical_move_in_date_precision',
        'gender',
        'origin_address',
        'phone',
        'email',
        'occupation',
        'institution',
        'emergency_contact_name',
        'emergency_contact_phone',
        'vehicle_number',
        'vehicle_image',
        'status',
        'portal_access_status',
        'portal_activated_at',
        'portal_deactivated_at',
        'notes',
    ];

    protected $casts = [
        'birth_date' => 'date:Y-m-d',
        'historical_move_in_date' => 'date:Y-m-d',
        'historical_move_in_date_precision' => HistoricalMoveInDatePrecision::class,
        'status' => TenantStatus::class,
        'portal_access_status' => PortalAccessStatus::class,
        'portal_activated_at' => 'datetime',
        'portal_deactivated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function tenantDocuments()
    {
        return $this->hasMany(TenantDocument::class);
    }

    public function rentalContracts()
    {
        return $this->hasMany(RentalContract::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function deposits()
    {
        return $this->hasMany(Deposit::class);
    }

    public function meterReadings()
    {
        return $this->hasMany(MeterReading::class);
    }

    public function maintenanceRequests()
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function roomTransfers()
    {
        return $this->hasMany(RoomTransfer::class);
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function checkOuts()
    {
        return $this->hasMany(CheckOut::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', TenantStatus::Active);
    }
}
