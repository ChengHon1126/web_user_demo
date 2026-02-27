<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReimbursementFieldChangeLog extends Model
{
    protected $connection = 'wms';

    protected $table = 'reimbursement_field_change_logs';

    public $timestamps = false;

    protected $fillable = [
        'type',
        'key',
        'row_code',
        'field',
        'old_value',
        'new_value',
        'created_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
