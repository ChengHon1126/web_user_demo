<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Roles extends Model
{
    protected $table = 'roles';

    public $timestamps = true;

    //「允許被寫入」的欄位
    protected $fillable = [
        'name',
        'seq',
        'guard_name',
        'deleted',
    ];
    
    protected static function booted()
    {
        static::addGlobalScope('not_deleted', function ($query) {
            $query->where('deleted', false);
        });

        static::addGlobalScope('order_seq', function ($query) {
            $query->orderBy('seq');
        });
    }

    public function getCreatedAtAttribute($value)
    {
        return $value ? date('Y-m-d H:i', strtotime($value)) : null;
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by', 'account_id')
                    ->select(['account_id', 'name']);
    }

    public function users()
    {
        return $this->belongsToMany(\App\Models\User::class, 'model_has_roles', 'role_id', 'model_id');
    }
}