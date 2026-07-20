<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Support\Str;

class BaseModelObserver
{
    protected function log(string $action, $model, ?array $old = null, ?array $new = null): void
    {
        if (!auth()->check()) return;
        if ($model instanceof \App\Models\ActivityLog) return;
        $data = [
            'user_id' => auth()->id(),
            'action' => $action,
            'module' => $this->getModule($model),
            'record_id' => $model->id ?? null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ];
        if ($old !== null) $data['old_values'] = $old;
        if ($new !== null) $data['new_values'] = $new;
        ActivityLog::create($data);
    }

    public function created($model)
    {
        $this->log('created', $model, null, $this->sanitize($model->toArray()));
    }

    public function updated($model)
    {
        if (!$model->getDirty()) return;
        $this->log('updated', $model,
            $this->sanitize(array_intersect_key($model->getOriginal(), $model->getDirty())),
            $this->sanitize($model->getDirty())
        );
    }

    public function deleted($model)
    {
        $this->log('deleted', $model, $this->sanitize($model->toArray()));
    }

    public function restored($model)
    {
        $this->log('restored', $model, null, $this->sanitize($model->toArray()));
    }

    protected function getModule($model): string
    {
        return Str::snake(Str::pluralStudly(class_basename($model)));
    }

    protected function sanitize(array $data): array
    {
        $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];
        return array_diff_key($data, array_flip($hidden));
    }
}
