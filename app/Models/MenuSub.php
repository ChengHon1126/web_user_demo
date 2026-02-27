<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuSub extends Model
{
    protected $table = 'menu_sub';
    protected $primaryKey = 'id';
    public $timestamps = false;

    //「允許被寫入」的欄位
    protected $fillable = [
        'menu_id',
        'sub_name',
        'sub_seq',
        'sub_path',
        'is_external',
        'created_at',
        'updated_at',
        'maintainer_id',
    ];

    protected $casts = [
        'is_external' => 'boolean',
    ];

    public function menu(): BelongsTo {
        return $this->belongsTo(Menu::class, 'menu_id', 'menu_id');
    }

    public function maintainer()
    {
        return $this->belongsTo(\App\Models\User::class, 'maintainer_id', 'account_id')
                    ->select(['account_id', 'name']);
    }
    
    public function getMaintainerNameAttribute()
    {
        return $this->maintainer ? $this->maintainer->name : '無';
    }

    public function getCreatedAtAttribute($value)
    {
        return $value ? date('Y-m-d H:i', strtotime($value)) : null;
    }
}