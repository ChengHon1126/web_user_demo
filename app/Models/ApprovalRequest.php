<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ApprovalRequest extends Model
{
    use SoftDeletes;

    protected $table = 'approval_requests';
    protected $connection = 'wms'; // 使用 WMS 連接

    protected $fillable = [
        'flow_id',
        'flow_version',
        'model_type',
        'model_id',
        'area_no',
        'subject',
        'status',
        'current_step',
        'current_step_id',
        'created_by',
        'submitted_at',
        'completed_at',
    ];

    protected $casts = [
        'created_at'    => 'datetime:Y-m-d H:i',
        'submitted_at'  => 'datetime:Y-m-d H:i',
        'completed_at'  => 'datetime:Y-m-d H:i',
    ];
    
    // 自動產生唯一 key
    protected static function booted()
    {
        static::creating(function ($model) {
            do {
                $uuid = Str::random(15);
            } while (self::where('uuid', $uuid)->exists());

            $model->uuid = $uuid;
        });
    }

    /**
     * 狀態代碼
     */
    public const STATUS_DRAFT     = 0;//草稿
    public const STATUS_PENDING   = 1;//待審核
    public const STATUS_INPROGRESS= 2;//審核中
    public const STATUS_APPROVED  = 3;//已通過
    public const STATUS_REJECTED  = 4;//已駁回
    public const STATUS_CANCELLED = 5;//已作廢
    public const STATUS_BACK      = 6;//已退回
    public const STATUS_TRANSFER  = 7;//已轉他人處理
    public const STATUS_ADD_SIGN  = 8;//加簽中


    
    public function model()
    {
        return $this->morphTo();
    }

    /* public function requestable()
    {
        return $this->morphTo(null, 'model_type', 'model_id');
    } */

    // 所屬流程
    public function flow()
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }

    // 當前步驟
    public function currentStep()
    {
        /* return $this->belongsTo(ApprovalStep::class, 'current_step', 'step_slug')
            ->where('flow_id', $this->flow_id)
            ->where('flow_version', $this->flow_version); */        
        return $this->belongsTo(ApprovalStep::class, 'current_step_id');
    }

    // 當前處理人
    public function currentUsers()
    {
        return $this->hasMany(ApprovalAssignment::class, 'request_id')
            //->where('step_id', $this->current_step_id)
            ->where('status', 1) // 1 = pending
            ->with('user');
    }
    
    public function getCurrentStepUsersAttribute()
    {
        if (!$this->current_step_id) return collect();
        return $this->currentUsers()
            ->where('step_id', $this->current_step_id)
            ->get()
            ->pluck('user')
            ->filter();
    }

    // 分派紀錄
    public function assignments()
    {
        return $this->hasMany(ApprovalAssignment::class, 'request_id');
    }

    // 簽核紀錄
    public function logs()
    {
        return $this->hasMany(ApprovalLog::class, 'request_id');
    }

    // 建立者
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    // 
    public function status()
    {
        return $this->belongsTo(ApprovalStatus::class, 'status');
    }

    /*
    |--------------------------------------------------------------------------
    | 輔助方法
    |--------------------------------------------------------------------------
    */

    // 判斷是否完成
    public function isCompleted(): bool
    {
        return in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ]);
    }

    // 狀態名稱
    public function getStatusName(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT      => '草稿',
            self::STATUS_PENDING    => '待審核',
            self::STATUS_INPROGRESS => '審核中',
            self::STATUS_APPROVED   => '已通過',
            self::STATUS_REJECTED   => '已駁回',
            self::STATUS_CANCELLED  => '已取消',
            default                 => '未知',
        };
    }


    public function lastMyAssignment($userId = null)
    {
        $userId = $userId ?? auth()->id();
        return $this->assignments()
            ->where('step_id', $this->current_step_id)
            ->where('assigned_user_id', $userId)
            ->where('status', self::STATUS_PENDING)
            ->orderByDesc('id')
            ->first();
    }
}