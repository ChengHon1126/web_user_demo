<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Carbon\Carbon;

class FileUploadController extends Controller
{
    /**
     * 暫存檔案上傳
     */
    public function uploadTemp(Request $request)
    {
        // FilePond 單檔上傳時使用 'filepond' 欄位
        //$file = $request->file('filepond');

        // 如果沒有 filepond,嘗試從 attachments 陣列取第一個
        /* if (!$file && $request->hasFile('attachments')) {
            $files = $request->file('attachments');
            $file = is_array($files) ? $files[0] : $files;
        } */

        // 最後嘗試取第一個檔案
        /* if (!$file) {
            $allFiles = $request->allFiles();
            if (!empty($allFiles)) {
                $firstFile = reset($allFiles);
                $file = is_array($firstFile) ? $firstFile[0] : $firstFile;
            }
        }

        if (!$file) {
            Log::error('FileUpload: 未收到檔案', [
                'all_files' => $request->allFiles(),
                'all_input' => $request->all(),
            ]);
            
            return response()->json([
                'error' => '未收到檔案'
            ], 400);
        }

        // 驗證檔案
        try {
            $request->validate([
                '*' => 'nullable|file|max:50240', // 通配所有欄位
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 422);
        } */


        $allFiles = $request->allFiles();
        if (empty($allFiles)) {
            Log::error('FileUpload: 未收到檔案', [
                'all_input' => $request->all(),
            ]);

            return response()->json(['error' => '未收到檔案'], 400);
        }

        // ✅ 遞迴取得第一個檔案，處理任意深度的嵌套陣列
        function extractFirstFile($data) {
            if ($data instanceof \Illuminate\Http\UploadedFile) {
                return $data;
            }
            if (is_array($data)) {
                foreach ($data as $item) {
                    $file = extractFirstFile($item);
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        return $file;
                    }
                }
            }
            return null;
        }

        $file = extractFirstFile($allFiles);

        // ✅ 驗證檔案：移除通配驗證,改為直接驗證檔案物件
        Log::info('FileUpload File Check:', [
            'file_exists' => !is_null($file),
            'file_type' => is_object($file) ? get_class($file) : gettype($file),
            'is_uploaded_file' => $file instanceof \Illuminate\Http\UploadedFile,
        ]);
        
        if (!$file || !($file instanceof \Illuminate\Http\UploadedFile)) {
            return response()->json(['error' => '檔案格式錯誤'], 400);
        }

        // 驗證檔案大小和類型
        $maxSize = 50240; // 50MB (單位: KB)
        if ($file->getSize() > $maxSize * 1024) {
            return response()->json(['error' => '檔案超過 50MB 限制'], 422);
        }

        try {
            $userId = auth()->id();
            $originalName = $file->getClientOriginalName();
            $serverId = Str::random(15); // 使用短 ID 作為 serverId

            // ✅ 使用者隔離路徑: tmp/{user_id}/
            $filename = $serverId . '_' . $originalName;
            $path = $file->storeAs("tmp/{$userId}", $filename, 'local');

            // ✅ 建立檔案映射,存入 Cache (2小時過期)
            Cache::put("upload_tmp_{$serverId}", [
                'path' => $path,
                'user_id' => $userId,
                'original_name' => $originalName,
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'uploaded_at' => Carbon::now()->toDateTimeString(),
            ], now()->addHours(2));

            Log::info('FileUpload: 上傳成功', [
                'server_id' => $serverId,
                'path' => $path,
                'user_id' => $userId,
                'original_name' => $originalName,
            ]);

            // FilePond 需要的回應格式
            return response()->json([
                'serverId' => $serverId,  // ✅ 回傳短 ID,不暴露真實路徑
                'name' => $originalName,
                'size' => $file->getSize(),
            ]);
        } catch (\Exception $e) {
            Log::error('FileUpload: 上傳失敗', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => '檔案上傳失敗: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 刪除暫存檔案
     */
    public function deleteTemp(Request $request)
    {
        // FilePond 會直接傳 serverId 在 request body
        $serverId = $request->getContent();

        // 如果是 JSON 格式
        if ($request->isJson()) {
            $data = $request->json()->all();
            $serverId = $data['serverId'] ?? $serverId;
        }

        if (empty($serverId)) {
            return response()->json(['error' => 'serverId 為空'], 400);
        }

        try {
            // ✅ 從 Cache 取得檔案資訊
            $fileInfo = Cache::get("upload_tmp_{$serverId}");

            if (!$fileInfo) {
                Log::warning('FileUpload: serverId 不存在或已過期', [
                    'server_id' => $serverId,
                ]);
                return response()->json(['success' => true]); // 視為已刪除
            }

            // ✅ 驗證使用者權限
            if ($fileInfo['user_id'] !== auth()->id()) {
                Log::warning('FileUpload: 權限驗證失敗', [
                    'server_id' => $serverId,
                    'file_user_id' => $fileInfo['user_id'],
                    'current_user_id' => auth()->id(),
                ]);

                return response()->json([
                    'error' => '無權刪除此檔案'
                ], 403);
            }

            $path = $fileInfo['path'];

            // 刪除實體檔案
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }

            // 移除 Cache 記錄
            Cache::forget("upload_tmp_{$serverId}");

            Log::info('FileUpload: 刪除成功', [
                'server_id' => $serverId,
                'path' => $path,
            ]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('FileUpload: 刪除失敗', [
                'server_id' => $serverId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => '檔案刪除失敗'
            ], 500);
        }
    }

    /**
     * 載入暫存檔案
     */
    public function loadTemp(Request $request, $serverId)
    {
        try {
            // ✅ 從 Cache 取得檔案資訊
            $fileInfo = Cache::get("upload_tmp_{$serverId}");

            if (!$fileInfo) {
                Log::warning('FileUpload: serverId 不存在或已過期', [
                    'server_id' => $serverId,
                ]);
                abort(404, '檔案不存在或已過期');
            }

            // ✅ 驗證使用者權限
            if ($fileInfo['user_id'] !== auth()->id()) {
                Log::warning('FileUpload: 權限驗證失敗', [
                    'server_id' => $serverId,
                    'file_user_id' => $fileInfo['user_id'],
                    'current_user_id' => auth()->id(),
                ]);
                abort(403, '無權存取此檔案');
            }

            $path = $fileInfo['path'];

            if (!Storage::disk('local')->exists($path)) {
                Log::warning('FileUpload: 實體檔案不存在', [
                    'server_id' => $serverId,
                    'path' => $path,
                ]);
                abort(404, '檔案不存在');
            }

            return Storage::disk('local')->response($path);
        } catch (\Exception $e) {
            Log::error('FileUpload: 載入失敗', [
                'server_id' => $serverId,
                'error' => $e->getMessage(),
            ]);
            abort(500, '檔案載入失敗');
        }
    }

    //批次搬移到正式路徑並建立 Files 記錄
    public function moveAndCreateFiles(array $serverIds, $fileable, $dir, string $category = 'uploads'): array
    {
        //ddd($category);
        $files = [];

        foreach ($serverIds as $serverId) {
            $fileInfo = Cache::get("upload_tmp_{$serverId}");

            if (!$fileInfo || $fileInfo['user_id'] !== auth()->id()) {
                continue;
            }

            $tempPath = $fileInfo['path'];

            // 產生正式路徑
            $extension = pathinfo($fileInfo['original_name'], PATHINFO_EXTENSION);
            $fileName = Str::uuid() . '.' . $extension;
            $id = $fileable ? $fileable->id : date('Y/m');
            $directory = "{$dir}/{$id}/{$category}";
            //$directory = "{$category}/" . date('Y/m');
            $finalPath = "{$directory}/{$fileName}";

            // 移動檔案
            if (Storage::disk('local')->exists($tempPath)) {
                Storage::disk('local')->move($tempPath, $finalPath);

                // ✅ 建立 Files 記錄
                $file = \App\Models\Files::create([
                    'fileable_type' => $fileable ? get_class($fileable) : null,
                    'fileable_id' => $fileable ? $fileable->id : null,
                    'disk' => 'local',
                    'path' => $finalPath,
                    'filename' => $fileInfo['original_name'],
                    'mime_type' => $fileInfo['mime_type'],
                    'size' => $fileInfo['size'],
                    'category' => $category,
                    'hash_name' => $fileName,
                    'created_by' => auth()->id(),
                ]);

                $files[] = $file;

                Cache::forget("upload_tmp_{$serverId}");

                Log::info('FileUpload: 檔案搬移並建立記錄', [
                    'server_id' => $serverId,
                    'file_id' => $file->id,
                    'final_path' => $finalPath,
                ]);
            }
        }

        return $files;
    }

    /**
     * 將暫存檔案移動到正式路徑
     * 在表單提交時呼叫此方法
     */
    /* public function moveToFinal(array $serverIds, string $finalPath): array
    {
        $movedFiles = [];

        foreach ($serverIds as $serverId) {
            $fileInfo = Cache::get("upload_tmp_{$serverId}");
            
            if (!$fileInfo) {
                Log::warning('FileUpload: serverId 不存在,跳過', [
                    'server_id' => $serverId,
                ]);
                continue;
            }

            // 驗證使用者權限
            if ($fileInfo['user_id'] !== auth()->id()) {
                Log::warning('FileUpload: 權限驗證失敗,跳過', [
                    'server_id' => $serverId,
                ]);
                continue;
            }

            $tempPath = $fileInfo['path'];
            $finalFilePath = "{$finalPath}/" . basename($tempPath);

            // 移動檔案
            if (Storage::disk('public')->exists($tempPath)) {
                Storage::disk('public')->move($tempPath, $finalFilePath);
                
                $movedFiles[] = [
                    'path' => $finalFilePath,
                    'name' => $fileInfo['original_name'],
                    'size' => $fileInfo['size'],
                    'mime_type' => $fileInfo['mime_type'],
                ];

                // 移除 Cache 記錄
                Cache::forget("upload_tmp_{$serverId}");

                Log::info('FileUpload: 檔案移動成功', [
                    'server_id' => $serverId,
                    'from' => $tempPath,
                    'to' => $finalFilePath,
                ]);
            }
        }

        return $movedFiles;
    } */
}
