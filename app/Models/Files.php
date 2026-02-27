<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Vinkla\Hashids\Facades\Hashids;
use Illuminate\Support\Facades\URL;

class Files extends Model
{
    use SoftDeletes;

    protected $table = 'files';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $connection = 'wms';

    protected $fillable = [
        'fileable_type',
        'fileable_id',
        'disk',
        'path',
        'filename',
        'mime_type',
        'size',
        'category',
        'hash_name',
        'created_by',
    ];

    public function fileable()
    {
        return $this->morphTo();
    }

    public function hashid()
    {
        return Hashids::encode($this->id);
    }

    // 取得檔案下載連結
    public function url()
    {
        if ($this->disk === 's3') {
            return Storage::disk('s3')->temporaryUrl($this->path, now()->addMinutes(5));
        }
        // local disk
        return route('files.download', ['hash' => $this->hashid()]);
        //return route('files.download', $this->id); // 透過 route 下載
    }

    // 取得檔案預覽連結
    //public function previewUrl()
    public function signedPreviewUrl()
    {
        return URL::signedRoute('files.preview', [
            'hash' => $this->hashid(),
            'ext' => pathinfo($this->filename, PATHINFO_EXTENSION),
        ], now()->addMinutes(600));
    }

    public function ext()
    {
        return pathinfo($this->filename, PATHINFO_EXTENSION);
    }
    
    public function type()
    {
        $ext = strtolower(pathinfo($this->filename, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return 'image';
        } elseif (in_array($ext, ['doc', 'docx'])) {
            return 'word';
        } elseif (in_array($ext, ['xls', 'xlsx'])) {
            return 'excel';
        } elseif ($ext === 'pdf') {
            return 'pdf';
        } elseif (in_array($ext, ['zip', '7z'])) {
            return 'zip';
        } else {
            return 'other';
        }
    }

    // 儲存多個檔案
    public static function storeFiles(array $uploadedFiles, $fileable = null, $category = 'uploads', $userId = null)
    {
        $results = [];
        foreach ($uploadedFiles as $uploadedFile) {
            $results[] = self::storeFile($uploadedFile, $fileable, $category, $userId);
        }
        return $results;
    }

    // 儲存單一檔案
    public static function storeFile($uploadedFile, $fileable = null, $category = 'uploads', $userId = null)
    {        // 生成唯一檔名
        $hashName = Str::uuid() . '.' . $uploadedFile->getClientOriginalExtension();
        $userId = $userId ?? auth()->id();
        $folder = $fileable ? strtolower(class_basename($fileable)) . "/{$fileable->id}/{$category}" : $category;

        // 儲存檔案
        $path = $uploadedFile->store($folder);

        // 限制原始檔名長度，保留副檔名
        $originalFilename = $uploadedFile->getClientOriginalName();
        if (mb_strlen($originalFilename) > 100) {
            $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
            $nameWithoutExt = pathinfo($originalFilename, PATHINFO_FILENAME);
            $maxNameLength = 100 - mb_strlen($extension) - 4; // 減去副檔名長度和 "..."
            $limitedFilename = mb_substr($nameWithoutExt, 0, $maxNameLength) . ($extension ? '.' . $extension : '');
        } else {
            $limitedFilename = $originalFilename;
        }

        // 建立資料庫記錄
        return self::create([
            'fileable_type' => $fileable?->getMorphClass(),
            'fileable_id' => $fileable?->id,
            'disk' => 'local',
            'path' => $path,
            'filename' => $limitedFilename,
            'mime_type' => $uploadedFile->getMimeType(),
            'size' => $uploadedFile->getSize(),
            'category' => $category,
            'hash_name' => basename($path),
            'created_by' => $userId,
        ]);
    }
    //從 FilePond 暫存搬移檔案
    /*public static function storeFromFilepond($filepondId, $fileable = null, $category = 'uploads', $userId = null)
    {
        $tmpPath = "tmp/filepond/{$filepondId}";
        
        if (!Storage::disk('local')->exists($tmpPath)) {
            throw new \Exception("暫存檔案不存在: {$filepondId}");
        }

        // 取得原始檔名
        $originalName = cache()->get("filepond.{$filepondId}");
        if (!$originalName) {
            throw new \Exception("無法取得原始檔名");
        }

        // 產生唯一檔名
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $fileName = Str::uuid() . '.' . $extension;
        
        // 決定儲存路徑
        $disk = config('filesystems.default', 'local');
        $directory = "{$category}/" . date('Y/m');
        $fullPath = "{$directory}/{$fileName}";

        // 搬移檔案
        Storage::disk($disk)->put(
            $fullPath,
            Storage::disk('local')->get($tmpPath)
        );

        // 刪除暫存檔案
        Storage::disk('local')->delete($tmpPath);
        cache()->forget("filepond.{$filepondId}");

        // 建立資料庫記錄
        $file = self::create([
            'fileable_type' => $fileable ? get_class($fileable) : null,
            'fileable_id' => $fileable ? $fileable->id : null,
            'disk' => $disk,
            'path' => $fullPath,
            'filename' => $originalName,
            'mime_type' => Storage::disk($disk)->mimeType($fullPath),
            'size' => Storage::disk($disk)->size($fullPath),
            'created_by' => $userId ?? auth()->id(),
        ]);

        return $file;
    }

    //批次處理 FilePond 暫存檔案
    public static function storeMultipleFromFilepond(array $filepondIds, $fileable = null, $category = 'uploads', $userId = null)
    {
        $results = [];
        foreach ($filepondIds as $filepondId) {
            $results[] = self::storeFromFilepond($filepondId, $fileable, $category, $userId);
        }
        return $results;
    }*/
}
