<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $table = 'area';
    protected $primaryKey = 'area_no';
    protected $keyType = 'string';
    public $timestamps = false;

    public function userAreas()
    {
        return $this->hasMany(UserArea::class, 'area_no', 'area_no');
    }
}