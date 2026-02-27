<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReimbursementVendorActionLog extends Model
{
    protected $table = 'reimbursement_vendor_action_logs';

    public $timestamps = false;

    protected $fillable = [
        'bill_no',
        'action',
        'prev_state',
        'new_state',
        'note',
        'created_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // 關聯操作人
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
