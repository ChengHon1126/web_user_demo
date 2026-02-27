<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserArea extends Model
{
    protected $table = 'users_area';
    public $timestamps = false;

    protected $fillable = [
        'account_id',
        'area_no',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'account_id', 'account_id');
    }
    
    public function area()
    {
        return $this->belongsTo(\App\Models\Area::class, 'area_no', 'area_no');
    }

    public static function getAccountAreaMap()
    {
        return self::all()
            ->groupBy('account_id')
            ->map(function ($items) {
                return $items->pluck('area_no')->toArray();
            })
            ->toArray();
    }
}