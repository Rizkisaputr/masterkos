<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyFeatureOverride extends Model
{
    protected $fillable = ['company_id', 'feature_id', 'enabled', 'reason', 'set_by'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public function company() { return $this->belongsTo(Company::class); }
    public function feature() { return $this->belongsTo(Feature::class); }
    public function setBy() { return $this->belongsTo(User::class, 'set_by'); }
}
