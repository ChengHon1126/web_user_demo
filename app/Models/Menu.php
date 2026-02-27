<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'menu_id';
    public $timestamps = true;

    //「允許被寫入」的欄位
    protected $fillable = [
        'menu_name',
        'menu_path',
        'menu_seq',
        'created_at',
        'updated_at',
    ];

    public function menuSubs(): HasMany {
        return $this->hasMany(MenuSub::class, 'menu_id', 'menu_id');
    }

    public function getCreatedAtAttribute($value)
    {
        return $value ? date('Y-m-d H:i', strtotime($value)) : null;
    }
}