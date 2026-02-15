<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            self::logAudit('created', $model);
        });

        static::updated(function ($model) {
            self::logAudit('updated', $model, $model->getChanges());
        });

        static::deleted(function ($model) {
            self::logAudit('deleted', $model);
        });
    }

    protected static function logAudit(string $action, $model, array $changes = []): void
    {
        $userId = Auth::id();
        $modelClass = class_basename($model);
        
        $data = [
            'action' => $action,
            'model' => $modelClass,
            'model_id' => $model->getKey(),
            'user_id' => $userId,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'changes' => $changes,
        ];

        Log::channel('audit')->info("{$action} {$modelClass}", $data);
    }
}
