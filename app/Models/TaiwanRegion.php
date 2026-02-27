<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaiwanRegion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'city_id',
        'name',
        'code',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * 關聯:縣市
     */
    public function city()
    {
        return $this->belongsTo(TaiwanCity::class, 'city_id');
    }

    /**
     * 取得完整地址
     */
    public function getFullNameAttribute()
    {
        return $this->city->name . $this->name;
    }

    /**
     * Scope: 只取啟用的
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
