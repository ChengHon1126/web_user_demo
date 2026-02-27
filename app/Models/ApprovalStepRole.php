<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalStepRole extends Model
{
    use SoftDeletes;

    protected $table = 'approval_steps_roles';

    protected $fillable = [
        'step_id',
        'role_id',
        'role_type',
        'user_id',
        'form_field',
        'special_user',
        'area_no',
        'created_at',
        'updated_at',
    ];

    public function step()
    {
        return $this->belongsTo(ApprovalStep::class, 'step_id');
    }
    
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // 統一拿審核對象
    public function getAssigneeAttribute()
    {
        return match ($this->role_type) {
            1 => $this->role,                // 角色
            2 => $this->user,                // 指定使用者
            3 => $this->form_field,          // 表單欄位名稱（可能要程式再解析成 user/role）
            4 => $this->special_user,        // 特殊人員
            default => null,
        };
    }
}