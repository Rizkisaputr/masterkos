<?php

namespace App\Models;

use App\Enums\CompanyMembershipStatus;
use App\Enums\CompanyMembershipType;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CompanyUser extends Pivot
{
    protected $table = 'company_users';

    public $incrementing = true;

    protected $fillable = [
        'company_id',
        'user_id',
        'membership_type',
        'status',
        'is_default',
        'assigned_by',
        'joined_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'membership_type' => CompanyMembershipType::class,
            'status' => CompanyMembershipStatus::class,
            'is_default' => 'boolean',
            'joined_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
