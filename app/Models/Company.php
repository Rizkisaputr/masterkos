<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'slug',
        'status',
        'timezone',
        'owner_name',
        'email',
        'phone',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
        ];
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->using(CompanyUser::class)
            ->withPivot([
                'id', 'membership_type', 'status', 'is_default', 'assigned_by',
                'joined_at', 'revoked_at',
            ])
            ->withTimestamps();
    }

    public function memberships()
    {
        return $this->hasMany(CompanyUser::class);
    }

    public function properties()
    {
        return $this->hasMany(Property::class);
    }

    public function roomTypes()
    {
        return $this->hasMany(RoomType::class);
    }

    public function facilities()
    {
        return $this->hasMany(Facility::class);
    }

    public function planAssignment()
    {
        return $this->hasOne(CompanyPlanAssignment::class);
    }

    public function featureOverrides()
    {
        return $this->hasMany(CompanyFeatureOverride::class);
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }
}
