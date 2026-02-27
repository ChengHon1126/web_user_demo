<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class T8Post extends Model
{
    protected $table = 't8_post';
    protected $primaryKey = 'post_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true;

    protected $fillable = [
        'post_id',
        'post_name',
        'is_active',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
    
    // 關聯：職稱人員
    public function persons(): HasMany
    {
        return $this->hasMany(T8Person::class, 'post_id', 'post_id');
    }

    // 取得啟用中的職稱
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}