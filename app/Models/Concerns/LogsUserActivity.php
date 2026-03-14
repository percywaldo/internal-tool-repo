<?php

namespace App\Models\Concerns;

use App\Models\UserLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

trait LogsUserActivity
{
    protected static function bootLogsUserActivity(): void
    {
        static::created(function ($model): void {
            static::writeUserLog('created', $model);
        });

        static::updated(function ($model): void {
            static::writeUserLog('updated', $model);
        });

        static::deleted(function ($model): void {
            static::writeUserLog('deleted', $model);
        });
    }

    protected static function writeUserLog(string $action, object $model): void
    {
        try {
            if (app()->runningInConsole() || ! Schema::hasTable('user_logs')) {
                return;
            }

            $userId = Auth::id();
            if (! $userId) {
                return;
            }

            $modelName = class_basename($model);
            $entityType = strtolower($modelName);
            $entityId = method_exists($model, 'getKey') ? $model->getKey() : null;

            $identifier = '';
            if (isset($model->invoice_number) && filled($model->invoice_number)) {
                $identifier = " ({$model->invoice_number})";
            } elseif (isset($model->name) && filled($model->name)) {
                $identifier = " ({$model->name})";
            }

            UserLog::query()->create([
                'user_id' => $userId,
                'action' => "{$entityType}_{$action}",
                'entity_type' => $entityType,
                'entity_id' => $entityId ? (int) $entityId : null,
                'message' => "{$modelName}{$identifier} {$action}.",
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (Throwable) {
            // User activity logging must never block core app flows.
        }
    }
}
