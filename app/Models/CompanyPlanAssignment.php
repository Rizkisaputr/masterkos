<?php

namespace App\Models;

use App\Enums\PlanAssignmentStatus;
use Illuminate\Database\Eloquent\Model;

class CompanyPlanAssignment extends Model
{
    protected $fillable = ['company_id', 'plan_id', 'status', 'starts_at', 'ends_at', 'assigned_by', 'notes'];

    protected function casts(): array
    {
        return ['status' => PlanAssignmentStatus::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function company() { return $this->belongsTo(Company::class); }
    public function plan() { return $this->belongsTo(Plan::class); }
    public function assignedBy() { return $this->belongsTo(User::class, 'assigned_by'); }
}
