<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

trait HasAuditFields
{
    /**
     * Boot the trait
     */
    protected static function bootHasAuditFields()
    {
        // 新增時記錄建立人
        static::creating(function ($model) {
            if (Auth::check() && $model->hasColumn('created_by')) {
                $model->created_by = Auth::id();
            }
        });

        // 更新時記錄更新人
        static::updating(function ($model) {
            if (Auth::check() && $model->hasColumn('updated_by')) {
                $model->updated_by = Auth::id();
            }
        });

        // 軟刪除時記錄刪除人
        static::deleting(function ($model) {
            if (Auth::check()
                && method_exists($model, 'runSoftDelete')
                && $model->hasColumn('deleted_by')) {
                $model->deleted_by = Auth::id();
                $model->saveQuietly();
            }
        });
    }

    /**
     * 檢查資料表是否有指定欄位
     */
    protected function hasColumn(string $column): bool
    {
        return in_array($column, $this->fillable ?? [])
            || array_key_exists($column, $this->casts ?? []);
    }

}
