<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalAssignment extends Model
{
    use SoftDeletes;

    protected $table = 'approval_assignments';

    protected $fillable = [
        'request_id',
        'step_id',
        'assigned_user_id',
        'assigned_role_id', //待移除
        'area_no',
        'status',           // 1: 指派中, 2: 已接受, 3: 已拒絕, 4: 已完成
        'go_to_step_id',
        'go_to_assignment_id',
        'acted_by',
        'acted_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'request_id');
    }

}