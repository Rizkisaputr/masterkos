<?php

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['key', 'name', 'description', 'status', 'sort_order'];

    protected function casts(): array
    {
        return ['status' => PlanStatus::class, 'sort_order' => 'integer'];
    }

    public function features()
    {
        return $this->belongsToMany(Feature::class, 'plan_features')->withTimestamps();
    }

    public function companyAssignments()
    {
        return $this->hasMany(CompanyPlanAssignment::class);
    }
}
