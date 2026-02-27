<?php

namespace App\Actions\Common;

use Illuminate\Support\Facades\Auth;
// syncFiles($model, $files, $dir, $relation = 'files', $category = null)
// (Model, 前端傳來的檔案陣列, 存放目錄, 關聯名稱, 分類名稱)
class File
{
    // 同步檔案
    public static function syncFiles($model, $files, $dir, $relation = 'files', $category = null)
    {
        // ddd($files);
        if (!is_array($files) || count($files) === 0) {
            return;
        }

        // 如果沒有指定 category，使用 relation 作為 category（向後相容）
        if ($category === null) {
            $category = $relation;
        }

        // 舊檔案 id (數字型態)
        $keepFileIds = collect($files)
            ->filter(fn($v) => is_numeric($v))
            ->map(fn($v) => (int)$v)
            ->toArray();
        // ddd($keepFileIds);
        // 刪除被移除的舊檔案（僅 update 需要，store 時不會有舊檔案）
        if ($model->exists) {
            $model->{$relation}()
                ->whereNotIn('id', $keepFileIds) //排除要保留的檔案
                ->each(function ($file) {
                    \Storage::disk($file->disk)->delete($file->path);
                    $file->delete();
                });
        }

        // 新上傳的 serverId
        $tmpServerIds = collect($files)
            ->filter(fn($v) => !is_numeric($v))
            ->toArray();
        // ddd($tmpServerIds);
        if (count($tmpServerIds) > 0) {
            app(\App\Http\Controllers\FileUploadController::class)
                ->moveAndCreateFiles($tmpServerIds, $model, $dir, $category);
        }
    }
}
