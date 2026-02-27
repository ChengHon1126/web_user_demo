<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;
use Vinkla\Hashids\Facades\Hashids;

class FileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        //return parent::toArray($request);
        return [
            'id' => $this->id,
            'name' => $this->filename,
            'url' => $this->url(),
            'preview_url' => $this->getPreviewUrl(),
            'type' => $this->type(),
            'size' => $this->size,
            'size_formatted' => $this->formatBytes($this->size),
        ];
    }

    private function formatBytes($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' bytes';
    }

    
    private function getPreviewUrl(): string
    {
        $ext = pathinfo($this->filename, PATHINFO_EXTENSION);
        
        return URL::signedRoute('files.preview', [
            'hash' => Hashids::encode($this->id),
            'ext' => $ext,
        ], now()->addDay()); 
    }
}
