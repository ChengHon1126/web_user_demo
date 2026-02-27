<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaiwanCity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'area_no',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * 關聯：區域
     */
    public function regions()
    {
        return $this->hasMany(TaiwanRegion::class, 'city_id')->orderBy('sort_order');
    }

    /**
     * 關聯：啟用的區域
     */
    public function activeRegions()
    {
        return $this->regions()->where('is_active', true);
    }

    /**
     * Scope: 只取啟用的
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Scope: 按區域編號篩選
     */
    public function scopeByAreaNo($query, $areaNo)
    {
        return $query->where('area_no', $areaNo);
    }
}
