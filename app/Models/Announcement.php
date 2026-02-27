<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;
    const STATUS_DRAFT = 0;      // 草稿
    const STATUS_PUBLISHED = 1;  // 發布
    const STATUS_ARCHIVED = 2;   // 下架

    protected $table = 'announcement';
    protected $fillable = [
        'title',
        'content',
        'type_id',
        'status',
        'is_pinned',
        'is_forced_read',
        'start_at',
        'end_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'approval_status',
        'approval_requests_id',
    ];
    
    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_pinned' => 'boolean',
        'is_forced_read' => 'boolean',
        'status' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
        'deleted_at' => 'datetime:Y-m-d H:i',
        //'approval_status' => ApprovalStatus::class,
    ];

    public function getMorphClass()
    {
        return static::class;
    }

    //範圍：已發布公告
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    //範圍：有效公告
    public function scopeActive($query)
    {
        $now = now();

        return $query
            ->where(function ($q) use ($now) {
                $q->whereNull('start_at')
                ->orWhere('start_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_at')
                ->orWhere('end_at', '>=', $now);
            });
    }

    /**
     * 關聯:公告類型
     */
    public function type()
    {
        return $this->belongsTo(AnnouncementType::class, 'type_id');
    }

    /**
     * 關聯:閱讀記錄
     */
    public function reads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    /**
     * 關聯:發布對象
     */
    public function targets()
    {
        return $this->hasMany(AnnouncementTarget::class);
    }    

    /**
     * 關聯:附件
     */
    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable')
            ->where('category', 'attachments');
    }

    //關聯：公告 → 使用者 (建立者)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    //關聯：公告 → 使用者 (更新者)
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    //關聯：公告 → 使用者 (刪除者)
    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by', 'id');
    }


    public function approvalStatus()
    {
        return $this->belongsTo(ApprovalStatus::class, 'approval_status', 'id');
    }

    //關聯：日誌 → 簽核流程
    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_requests_id', 'id');
    }

    public function isTargetAll(): bool
    {
        return $this->targets()
            ->where('target_type', 'all')
            ->where('is_excluded', false)
            ->exists();
    }

    public function getSelectedRoleIds(): array
    {
        return $this->targets()
            ->where('target_type', 'role')
            ->where('is_excluded', false)
            ->pluck('target_id')
            ->toArray();
    }

    public function getSelectedDepartmentIds(): array
    {
        return $this->targets()
            ->where('target_type', 'department')
            ->where('is_excluded', false)
            ->pluck('target_id')
            ->toArray();
    }

    public function getExcludedRoleIds(): array
    {
        return $this->targets()
            ->where('target_type', 'role')
            ->where('is_excluded', true)
            ->pluck('target_id')
            ->toArray();
    }

    public function getExcludedDepartmentIds(): array
    {
        return $this->targets()
            ->where('target_type', 'department')
            ->where('is_excluded', true)
            ->pluck('target_id')
            ->toArray();
    }
    /**
     * 已閱讀的使用者
     */
    public function readByUsers()
    {
        return $this->belongsToMany(User::class, 'announcement_read_logs')
                    ->withPivot('read_at', 'ip_address');
    }

    /**
     * 檢查特定使用者是否已閱讀
     */
    public function isReadBy(User $user): bool
    {
        return $this->readLogs()
                    ->where('user_id', $user->id)
                    //->whereNotNull('acknowledged_at')
                    ->exists();
    }

    /**
     * 標記為已閱讀
     */
    public function markAsReadBy(User $user): AnnouncementRead
    {
        $read = AnnouncementRead::firstOrCreate(
            [
                'announcement_id' => $this->id,
                'user_id' => $user->id,
            ],
            [
                'read_at' => now(),
                'ip_address' => request()->ip(),
            ]
        );
        return $read;
    }

    /**
     * 取得閱讀率
     */
    public function getReadRate(): float
    {
        $totalUsers = User::count();
        if ($totalUsers === 0) {
            return 0;
        }
        
        $readCount = $this->reads()->count();
        return round(($readCount / $totalUsers) * 100, 2);
    }

    /**
     * 取得未閱讀的使用者
     */
    public function unreadUsers()
    {
        $readUserIds = $this->reads()->pluck('user_id');
        return User::whereNotIn('id', $readUserIds)->get();
    }














    /**
     * 同步發布對象設定
     * 
     * @param Request $request
     * @return void
     */
    public function syncTargets(Request $request): void
    {
        // 清除舊設定
        $this->targets()->delete();
        
        // === 處理發布對象 ===
        if ($request->has('target_all')) {
            $this->targets()->create([
                'target_type' => 'all',
                'is_excluded' => false,
                'target_id' => null,
            ]);
        } else {
            if ($request->has('target_roles')) {
                foreach ($request->target_roles as $roleId) {
                    $this->targets()->create([
                        'target_type' => 'role',
                        'is_excluded' => false,
                        'target_id' => $roleId,
                    ]);
                }
            }

            if ($request->has('target_departs')) {
                foreach ($request->target_departs as $deptId) {
                    $this->targets()->create([
                        'target_type' => 'department',
                        'is_excluded' => false,
                        'target_id' => $deptId,
                    ]);
                }
            }
        }

        // === 處理排除對象 ===
        if ($request->has('exclude_roles')) {
            foreach ($request->exclude_roles as $roleId) {
                $this->targets()->create([
                    'target_type' => 'role',
                    'is_excluded' => true,
                    'target_id' => $roleId,
                ]);
            }
        }

        if ($request->has('exclude_departs')) {
            foreach ($request->exclude_departs as $deptId) {
                $this->targets()->create([
                    'target_type' => 'department',
                    'is_excluded' => true,
                    'target_id' => $deptId,
                ]);
            }
        }
    }
}