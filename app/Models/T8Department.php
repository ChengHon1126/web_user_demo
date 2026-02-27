<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class T8Department extends Model
{
    protected $table = 't8_department';
    protected $primaryKey = 'dept_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'dept_id',
        'dept_name',
        'parent_dept_id',
        'leader_id',
        'is_active',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // 關聯：上層部門
    public function parent(): BelongsTo
    {
        return $this->belongsTo(T8Department::class, 'parent_dept_id', 'dept_id');
    }

    // 關聯：下層部門
    public function children(): HasMany
    {
        return $this->hasMany(T8Department::class, 'parent_dept_id', 'dept_id');
    }
    // 取得所有子部門ID（不含自己）
    public function allChildrenIds(): array
    {
        $ids = [];

        foreach ($this->children as $child) {
            $ids[] = $child->dept_id;
            $ids = array_merge($ids, $child->allChildrenIds());
        }

        return $ids;
    }

    /**
     * 取得所有子部門ID（含自己）
     */
    public function allChildrenIdsIncludeSelf(): array
    {
        $ids = [$this->dept_id];
        $ids = array_merge($ids, $this->allChildrenIds());
        return $ids;
    }
    // 關聯：部門人員
    public function persons(): HasMany
    {
        return $this->hasMany(T8Person::class, 'dept_id', 'dept_id');
        /*
            // 取得資訊部所有未離職人員
            $department = T8Department::find('A203');
            $employees = $department->persons()->where('dimission_date', null)->get();
        */
    }

    // Scope：只取啟用的部門
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function getActive()
    {
         return self::where('is_active', true)
            ->where('dept_id', 'LIKE', 'A%')
            ->get();
    }

    /**
     * 取得部門完整路徑（名稱）
     */
    public function getFullPathAttribute(): string
    {
        $path = [$this->dept_name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->dept_name);
            $parent = $parent->parent;
        }

        return implode(' > ', $path);
    }
    /**
     * 取得部門完整路徑（ID）
     */
    public function getFullPathIdsAttribute(): array
    {
        $path = [$this->dept_id];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->dept_id);
            $parent = $parent->parent;
        }

        return $path;
    }
    /**
     * 根據部門名稱取得所有子部門ID
     */
    public static function getAllChildrenIdsByName($deptName)
    {
        $departments = self::where('dept_name', $deptName)->get();

        if ($departments->isEmpty()) {
            return [];
        }

        $ids = [];
        foreach ($departments as $department) {
            $ids[] = $department->dept_id;
            $ids = array_merge($ids, $department->allChildrenIds());
        }

        return array_unique($ids);
    }
    /**
     * 根據部門ID取得所有子部門ID（含自己）
     */
    public static function getAllChildrenIdsById($deptId)
    {
        $department = self::where('dept_id', $deptId)->first();

        if (!$department) {  // 這裡已經有檢查
            return [];
        }

        $ids = [$department->dept_id];
        return array_merge($ids, $department->allChildrenIds());
    }

    // 取得有啟用人員的啟用部門列表
    public static function getActiveDepartmentsWithActivePersons()
    {
        return self::whereHas('persons', function ($query) {
            $query->where('is_active', 1);
        })
            ->where('is_active', 1)
            ->where('dept_id', 'LIKE', 'A%')
            ->orderBy('dept_name')
            ->pluck('dept_name', 'dept_id')
            ->toArray();
    }

    // 取得自己+所有子部門 ids
    public static function getActiveDepartmentsWithActivePersonsByRoot(string $deptId): array
    {
        $ids = self::getAllChildrenIdsById($deptId);

        if (empty($ids)) {
            return [];
        }

        return self::whereIn('dept_id', $ids)
            ->where('is_active', 1)
            ->whereHas('persons', function ($q) {
                $q->where('is_active', 1);
            })
            ->orderBy('dept_name')
            ->pluck('dept_name', 'dept_id')
            ->toArray();
    }
}
