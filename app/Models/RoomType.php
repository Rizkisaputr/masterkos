<?php

namespace App\Models;

use App\Enums\BathroomType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'slug',
        'description',
        'default_capacity',
        'default_size',
        'bathroom_type',
        'daily_price',
        'weekly_price',
        'monthly_price',
        'quarterly_price',
        'semiannual_price',
        'annual_price',
        'default_deposit',
        'administration_fee',
        'is_active',
    ];

    protected $casts = [
        'default_capacity' => 'integer',
        'default_size' => 'decimal:2',
        'bathroom_type' => BathroomType::class,
        'daily_price' => 'decimal:2',
        'weekly_price' => 'decimal:2',
        'monthly_price' => 'decimal:2',
        'quarterly_price' => 'decimal:2',
        'semiannual_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
        'default_deposit' => 'decimal:2',
        'administration_fee' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'room_type_facilities')
            ->withPivot('quantity', 'notes');
    }

    public function prospectiveTenants()
    {
        return $this->hasMany(ProspectiveTenant::class);
    }
}
