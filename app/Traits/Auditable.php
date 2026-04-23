<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function (Model $model) {
            AuditLog::log('created', "Se creó un nuevo registro de " . class_basename($model), $model);
        });

        static::updated(function (Model $model) {
            $changes = $model->getChanges();
            // No loggear si solo cambió updated_at
            unset($changes['updated_at']);
            
            if (!empty($changes)) {
                AuditLog::log('updated', "Se actualizó un registro de " . class_basename($model), $model, [
                    'old' => array_intersect_key($model->getOriginal(), $changes),
                    'new' => $changes,
                ]);
            }
        });

        static::deleted(function (Model $model) {
            AuditLog::log('deleted', "Se eliminó un registro de " . class_basename($model), $model);
        });
    }
}
