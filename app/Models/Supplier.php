<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'contact',
        'phone',
        'email',
        'address',
        'is_active',
        'created_by',
        'updated_by'
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
