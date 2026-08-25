<?php

namespace App\Models;

use App\Support\CompanyPermissionTeamResolver;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'phone', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function locations()
    {
        return $this->hasMany(UserLocation::class);
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_users')
            ->using(CompanyUser::class)
            ->withPivot([
                'id', 'membership_type', 'status', 'is_default', 'assigned_by',
                'joined_at', 'revoked_at',
            ])
            ->withTimestamps();
    }

    public function companyMemberships()
    {
        return $this->hasMany(CompanyUser::class);
    }

    public function tenant()
    {
        return $this->hasOne(Tenant::class);
    }

    public function isPlatformSuperAdmin(): bool
    {
        return DB::table(config('permission.table_names.model_has_roles').' as model_roles')
            ->join(config('permission.table_names.roles').' as roles', 'roles.id', '=', 'model_roles.role_id')
            ->where('model_roles.company_id', CompanyPermissionTeamResolver::PLATFORM_TEAM_ID)
            ->where('model_roles.model_type', $this->getMorphClass())
            ->where('model_roles.model_id', $this->getKey())
            ->where('roles.name', 'superadmin')
            ->exists();
    }
}
