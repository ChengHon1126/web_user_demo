<?php

namespace App\Http\Controllers;

use App\Models\Files;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Response;
use Illuminate\Http\Request; 
//use Illuminate\Support\Facades\Crypt;
use Vinkla\Hashids\Facades\Hashids;

class FileDownloadController extends Controller
{
    /* public function download($hash, Request $request)
    {
        $id = Hashids::decode($hash)[0] ?? null;
        $file = Files::findOrFail($id);    // 手動查模型
        // 如果有 preview 參數，則線上預覽
        if ($request->has('preview') || $request->get('action') === 'preview') {
            return $this->preview($file);
        }
        return Storage::disk($file->disk)->download($file->path, $file->filename);
    } */

    public function download($hash, Request $request)
    {
        try {
            $id = Hashids::decode($hash)[0] ?? null;
            $file = Files::findOrFail($id);

            // 增加檢查
            $fullPath = Storage::disk($file->disk)->path($file->path);
            $exists = Storage::disk($file->disk)->exists($file->path);
            $readable = file_exists($fullPath) && is_readable($fullPath);

            if (!$exists) {
                return response()->json([
                    'error' => '檔案不存在',
                    'disk' => $file->disk,
                    'path' => $file->path,
                    'full_path' => $fullPath,
                ], 404);
            }

            if (!$readable) {
                return response()->json([
                    'error' => '檔案無法讀取 (權限問題)',
                    'full_path' => $fullPath,
                    'file_exists' => file_exists($fullPath),
                    'is_readable' => is_readable($fullPath),
                    'permissions' => substr(sprintf('%o', fileperms($fullPath)), -4) ?? 'N/A',
                ], 403);
            }

            if ($request->has('preview') || $request->get('action') === 'preview') {
                return $this->preview($file);
            }

            return Storage::disk($file->disk)->download($file->path, $file->filename);

        } catch (\Throwable $e) {

            // 直接顯示詳細訊息（Debug）
            return response()->json([
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'disk'  => $file->disk ?? null,
                'path'  => $file->path ?? null,
            ], 500);
        }
    }

    private function preview(Files $file)
    {
        $mime = Storage::disk($file->disk)->mimeType($file->path);
        $content = Storage::disk($file->disk)->get($file->path);

        return response($content, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="'.$file->filename.'"'
        ]);
    }

    public function previews(Request $request, $hash)
    {
        // Laravel 會自動驗證 signed middleware
        // 超過 expires 或 signature 不對就會 403
        $id = Hashids::decode($hash)[0] ?? null;
        $file = Files::findOrFail($id);

        $mime = Storage::disk($file->disk)->mimeType($file->path);
        $content = Storage::disk($file->disk)->get($file->path);

        return response($content)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline; filename="'.$file->filename.'"');
    }

    /* public function preview($hash)
    {
        // 如果傳入的是 hash，需要解碼
        if (is_string($hash)) {
            $id = Hashids::decode($hash)[0] ?? null;
            $file = Files::findOrFail($id);
        } else {
            // 如果是從 download 方法傳入的 Files 模型
            $file = $hash;
        }

        $filePath = Storage::disk($file->disk)->path($file->path);
        
        // 檢查檔案是否存在
        if (!Storage::disk($file->disk)->exists($file->path)) {
            abort(404, '檔案不存在');
        }

        // 取得檔案的 MIME 類型
        $mimeType = Storage::disk($file->disk)->mimeType($file->path);
        
        // 檢查是否為可預覽的檔案類型
        $previewableTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml',
            'application/pdf',
            'text/plain', 'text/html', 'text/css', 'text/javascript',
            'application/json', 'application/xml'
        ];

        if (!in_array($mimeType, $previewableTypes)) {
            // 不支援預覽的檔案類型，直接下載
            return Storage::disk($file->disk)->download($file->path, $file->filename);
        }

        // 回傳檔案進行線上預覽
        return response(Storage::disk($file->disk)->get($file->path))
                ->header('Content-Type', $mimeType)
                ->header('Content-Disposition', 'inline; filename="' . $file->filename . '"');
    } */
}