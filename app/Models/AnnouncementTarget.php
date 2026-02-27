<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnouncementTarget extends Model
{    
    protected $table = 'announcement_targets';
    public $timestamps = false;

    protected $fillable = [
        'announcement_id',
        'target_type',
        'is_excluded',
        'target_id',
    ];

    protected $casts = [
        'is_excluded' => 'boolean',
    ];

    /**
     * 關聯:公告
     */
    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    /**
     * Scope: 只取發布對象(非排除)
     */
    public function scopeIncluded($query)
    {
        return $query->where('is_excluded', false);
    }

    /**
     * Scope: 只取排除對象
     */
    public function scopeExcluded($query)
    {
        return $query->where('is_excluded', true);
    }

    /**
     * 取得目標實體 (polymorphic 關係)
     */
    public function target()
    {
        return match($this->target_type) {
            'role' => $this->belongsTo(\Spatie\Permission\Models\Role::class, 'target_id'),
            'department' => $this->belongsTo(T8Department::class, 'target_id', 'dept_id'),
            'user' => $this->belongsTo(\App\Models\User::class, 'target_id'),
            default => null,
        };
    }
}