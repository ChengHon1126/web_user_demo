<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AnnouncementRead extends Model
{    
    protected $table = 'announcement_reads';    
    public $timestamps = false; // 只用 read_at
    
    protected $fillable = [
        'announcement_id',
        'user_id',
        'read_at',
        'acknowledged_at',
        'ip_address',
    ];

    protected $casts = [
        'read_at'         => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    /**
     * 關聯到公告
     */
    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    /**
     * 關聯到使用者
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 是否已確認閱讀
     */
    public function isAcknowledged(): bool
    {
        return !is_null($this->acknowledged_at);
    }

    /**
     * 閱讀時長(秒)
     */
    public function getReadDurationAttribute(): ?int
    {
        if (!$this->read_at || !$this->acknowledged_at) {
            return null;
        }
        
        return $this->acknowledged_at->diffInSeconds($this->read_at);
    }
}