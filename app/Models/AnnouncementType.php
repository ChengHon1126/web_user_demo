<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnnouncementType extends Model
{    
    protected $table = 'announcement_types';   
    public $timestamps = false; 
    
    protected $fillable = [
        'code',
        'name',
        'color',
        'is_force_read',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_force_read' => 'boolean',
        'is_active'     => 'boolean',
        'sort_order'    => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function announcements()
    {
        return $this->hasMany(Announcement::class, 'type_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    // 只撈啟用的類型
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // 預設排序
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')
                     ->orderBy('id');
    }
}