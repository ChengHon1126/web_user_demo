<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Changes extends Model
{
    protected $table = 'changes';
    protected $fillable = [
        'table',
        'key',
        'field_name',
        'old_value',
        'new_value',
        'reason',
        'applicant_id',
        'applied_at',
        'first_status',
        'first_approver_id',
        'first_approved_at',
        'approver_id',
        'approved_at',
        'status',
        'change_type',
    ];
}
