<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExampleFormDetail extends Model
{
    protected $table = 'example_form_detail';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'parent_id',
        'wip_id',
        'facility_no',
    ];

    //關聯：明細 → 合約 (多對一)
    public function exampleForm()
    {
        return $this->belongsTo(ExampleForm::class, 'parent_id', 'id');
    }
}