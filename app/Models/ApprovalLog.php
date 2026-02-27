<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalLog extends Model
{
    use SoftDeletes;

    protected $table = 'approval_logs';

    protected $fillable = [
        'request_id',
        'step_id',
        'assignment_id',
        'user_id',
        'action',
        'comment',
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
        'deleted_at' => 'datetime:Y-m-d H:i',
    ];

    
    // 建立者
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function step()
    {
        return $this->belongsTo(ApprovalStep::class, 'step_id');
    }
    
    // 關聯：附加檔案 (多態一對多)
    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable');
    }
}