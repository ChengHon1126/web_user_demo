<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReimbursementEmployeeActionLog extends Model
{
    protected $table = 'reimbursement_employee_action_logs';

    public $timestamps = false;

    protected $fillable = [
        'rib_id',
        'action',
        'prev_state',
        'new_state',
        'note',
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
