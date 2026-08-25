<?php

namespace App\Services;

use App\Models\Feature;
use Illuminate\Validation\ValidationException;

class FeatureDependencyService
{
    public function addDependency(Feature $feature, Feature $dependency): void
    {
        if ($feature->is($dependency) || $this->reaches($dependency, $feature->id, [])) {
            throw ValidationException::withMessages([
                'dependency' => 'Dependency feature akan membentuk circular dependency.',
            ]);
        }

        $feature->dependencies()->syncWithoutDetaching([$dependency->id]);
    }

    private function reaches(Feature $feature, int $targetId, array $visited): bool
    {
        if ($feature->id === $targetId) {
            return true;
        }

        if (isset($visited[$feature->id])) {
            return false;
        }

        $visited[$feature->id] = true;
        foreach ($feature->dependencies()->get() as $dependency) {
            if ($this->reaches($dependency, $targetId, $visited)) {
                return true;
            }
        }

        return false;
    }
}
