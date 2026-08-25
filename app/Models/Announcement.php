<?php

namespace App\Models;

use App\Enums\TargetType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'title',
        'content',
        'target_type',
        'property_id',
        'building_id',
        'floor_id',
        'room_id',
        'tenant_id',
        'published_at',
        'expired_at',
        'is_active',
        'created_by',
    ];
    public function company(){return $this->belongsTo(Company::class);}

    protected $casts = [
        'published_at' => 'datetime',
        'expired_at' => 'datetime',
        'is_active' => 'boolean',
        'target_type' => TargetType::class,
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

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
