<?php

namespace App\Models;

use App\Enums\FacilityType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Facility extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'facility_type',
        'description',
        'additional_cost',
        'is_active',
    ];

    protected $casts = [
        'additional_cost' => 'decimal:2',
        'is_active' => 'boolean',
        'facility_type' => FacilityType::class,
    ];

    public function roomTypes()
    {
        return $this->belongsToMany(RoomType::class, 'room_type_facilities')
            ->withPivot('quantity', 'notes');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
