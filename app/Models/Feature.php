<?php

namespace App\Models;

use App\Enums\FeatureStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'name', 'module', 'description', 'status', 'sort_order'];

    protected function casts(): array
    {
        return ['status' => FeatureStatus::class, 'sort_order' => 'integer'];
    }

    public function dependencies()
    {
        return $this->belongsToMany(self::class, 'feature_dependencies', 'feature_id', 'depends_on_feature_id')->withTimestamps();
    }

    public function dependentFeatures()
    {
        return $this->belongsToMany(self::class, 'feature_dependencies', 'depends_on_feature_id', 'feature_id')->withTimestamps();
    }

    public function plans()
    {
        return $this->belongsToMany(Plan::class, 'plan_features')->withTimestamps();
    }

    public function overrides()
    {
        return $this->hasMany(CompanyFeatureOverride::class);
    }
}
