<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Delegate extends Model
{
    use SoftDeletes;

    protected $table = 'delegates';

    protected $fillable = [
        'original_user_id',
        'delegate_user_id',
        'start_date',
        'end_date',
        'reason',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // 關聯：原職務人員
    public function originalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_user_id');
    }

    // 關聯：代理人員
    public function delegateUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_user_id');
    }

    // 關聯：建立者
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // 關聯：更新者
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // 關聯：刪除者
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    // 關聯：代理範圍
    public function scopes(): HasMany
    {
        return $this->hasMany(DelegateScope::class, 'delegate_id');
    }

    // 檢查代理是否在有效期內
    public function isValidDelegate($date = null): bool
    {
        $checkDate = $date ? Carbon::parse($date) : Carbon::now();

        return $checkDate->greaterThanOrEqualTo($this->start_date) &&
            ($this->end_date === null || $checkDate->lessThanOrEqualTo($this->end_date));
    }

    // Scope：有效期內的代理
    public function scopeValidPeriod($query, $date = null)
    {
        $checkDate = $date ? Carbon::parse($date) : Carbon::now();

        return $query->where('start_date', '<=', $checkDate)
            ->where(function($q) use ($checkDate) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $checkDate);
            });
    }
    // 檢查是否為全範圍代理
    public function isFullScopeDelegate(): bool
    {
        return $this->scopes()->where('scope_type', 'all')->exists();
    }

    // 取得代理的子選單範圍
    public function getDelegateMenuSubs()
    {
        return $this->scopes()
            ->where('scope_type', 'menu_sub')
            ->with('menuSub.menu')
            ->get();
    }

    // 取得代理的特定權限
    public function getDelegatePermissions()
    {
        return $this->scopes()
            ->where('scope_type', 'permission')
            ->pluck('permission_name')
            ->toArray();
    }


    // 檢查特定權限是否在代理範圍內
    public function canDelegatePermission(string $permissionName): bool
    {
        // 如果是全範圍代理
        if ($this->isFullScopeDelegate()) {
            return true;
        }

        // 檢查特定權限
        if ($this->scopes()->where('scope_type', 'permission')
            ->where('permission_name', $permissionName)->exists()) {
            return true;
        }

        // 檢查子選單權限（權限格式為 menu.{menu_sub_id}.{action}）
        if (preg_match('/^menu\.(\d+)\./', $permissionName, $matches)) {
            $menuSubId = $matches[1];
            return $this->scopes()
                ->where('scope_type', 'menu_sub')
                ->where('menu_sub_id', $menuSubId)
                ->exists();
        }

        return false;
    }

    // 檢查是否可以代理特定的子選單
    public function canDelegateMenuSub(int $menuSubId): bool
    {
        // 如果是全範圍代理
        if ($this->isFullScopeDelegate()) {
            return true;
        }

        // 檢查特定子選單
        return $this->scopes()
            ->where('scope_type', 'menu_sub')
            ->where('menu_sub_id', $menuSubId)
            ->exists();
    }
}
