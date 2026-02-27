<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Lab404\Impersonate\Models\Impersonate; //模擬登入

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasRoles;
    use Impersonate;
    use SoftDeletes;

    protected $connection = 'wms';


    //「允許被寫入」的欄位
    protected $fillable = [
        'account_id',
        'area_no',
        'name',
        'email',
        'password',
        'is_sales',
        'is_warehouse',
        'is_maintenance',
        'updated_by',''
    ];

    // 轉成陣列或 JSON 時不顯示
    protected $hidden = [
        'password',
        'email_verified_at',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'remember_token',
        'current_team_id',
        'profile_photo_path',
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
        'email_verified_at' => 'datetime:Y-m-d H:i',
        'password' => 'hashed',
    ];

    /* protected static function booted()
    {
        // 自動載入 person 和 department 關聯
        static::addGlobalScope('withRelations', function ($builder) {
            $builder->with(['person', 'person.department']);
        });
    } */

    //protected $appends = ['area', 'area_name'];

    /* public function getAreaAttribute()
    {
        return $this->areas->pluck('area_no')->toArray();
    }
    public function getAreaNameAttribute()
    {
        // 取得所有區域代碼
        $areaNos = $this->areas->pluck('area_no');

        // 根據區域代碼查詢區域名稱
        return \App\Models\Area::whereIn('area_no', $areaNos)
            ->pluck('area_name')
            ->toArray();
    } */


    public function person()
    {
        return $this->hasOne(\App\Models\T8Person::class, 'person_id', 'account_id');
    }
    public function post()
    {
        return $this->belongsTo(\App\Models\T8Post::class, 'post_id', 'post_id');
    }
    public function department()
    {
        return $this->belongsTo(\App\Models\T8Department::class, 'dept_id', 'dept_id');
    }
    public function creator()
    {
        return $this->belongsTo(\App\Models\T8Person::class, 'created_by', 'person_id');
    }
    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }
    public function members()
    {
        return $this->hasMany(User::class, 'leader_id');
    }
    public function area()
    {
        return $this->belongsTo(\App\Models\Area::class, 'area_no', 'area_no');
    }
    public function areas()
    {
        return $this->hasMany(\App\Models\UserArea::class, 'account_id', 'account_id');
    }
    public function areaDetails()
    {
        return $this->belongsToMany(
            \App\Models\Area::class,     // 關聯模型
            'users_area',                 // pivot table
            'account_id',                // pivot.user_account_id
            'area_no',                   // pivot.area_no
            'account_id',                // user.account_id
            'area_no'                    // area.area_no
        );
    }

    /**
     * 取得部門 ID (從 T8Person 關聯)
     */
    public function getDeptIdAttribute(): ?string
    {
        return $this->person?->dept_id;
    }

    public function getPostNameAttribute(): ?string
    {
        return $this->person?->post?->post_name;
    }

    public static function getNameByAccountId($accountId)
    {
        return self::where('account_id', $accountId)->value('name');
    }

    public static function getActiveUsers($columns = ['id', 'account_id', 'name'], $exclude = null)
    {
        // 1. 取得所有未離職 user
        $query = self::active()->select($columns);
        if ($exclude) {
            // 支援傳入 id 或 account_id
            $query = $query //->where('account_id', '!=', $exclude)
                ->where('id', '!=', $exclude);
        }
        return $query->get();
    }


    public static function getNameWithAccountById($accountId): array
    {
        $user = self::where('account_id', $accountId)->first(['id', 'name', 'account_id']);
        $name =  $user ? "{$user->name}({$user->account_id})" : null;
        return [
            'id' => $user->id,
            'name' => $name,
        ];
    }

    public static function getNameWithAccountByIds($accountIds): array
    {
        return self::whereIn('account_id', collect($accountIds)->unique())
            ->get(['id', 'name', 'account_id'])
            ->mapWithKeys(fn($user) => [$user->id => "{$user->name}({$user->account_id})"])
            ->toArray();
    }

    public static function getActiveUsersWithDepartment($columns = ['account_id', 'name'])
    {
        return self::active()
            ->select($columns)
            ->with(['person:person_id,dept_id', 'person.department:dept_id,dept_name'])
            ->get()
            ->map(function ($user) {
                return [
                    'account_id' => $user->account_id,
                    'name' => $user->name,
                    'dept_id' => $user->person?->dept_id,
                    'dept_name' => $user->person?->department?->dept_name,
                ];
            });
    }

    public static function getUsersWithAreas($columns = ['id', 'account_id', 'name'])
    {
        // 1. 取得所有未離職 user
        $users = self::active()->select($columns)->get();

        // 2. 取得所有 user_area
        $userAreas = \App\Models\UserArea::whereIn('account_id', $users->pluck('account_id'))->get();

        // 3. 取得所有 area
        $areas = \App\Models\Area::whereIn('area_no', $userAreas->pluck('area_no'))->pluck('area_name', 'area_no');

        // 4. 組合
        return $users->map(function ($user) use ($userAreas, $areas) {
            $areaNos = $userAreas->where('account_id', $user->account_id)->pluck('area_no')->values();
            $areaNames = $areaNos->map(function ($areaNo) use ($areas) {
                return $areas[$areaNo] ?? null;
            })->filter()->values();
            return [
                'id' => $user->id,
                'account_id' => $user->account_id,
                'name' => $user->name,
                'area' => $areaNos->toArray(),
                'area_name' => $areaNames->toArray(),
            ];
        })->values()->toArray();
    }

    //未離職
    public function scopeActive($query)
    {
        return $query->whereHas('person', function ($q) {
            $q->whereNull('dimission_date');
        });
    }

    //是否已離職
    public function isDimission()
    {
        return !is_null($this->person->dimission_date);
    }
    /**
     * 判斷是否為協理級以上
     * @return bool
     */
    public function isManager(): bool
    {
        return $this->person?->post?->post_level < 10;
    }
    // 取得所有下屬 (遞迴)
    public function allMembersRecursive()
    {
        $members = $this->members;
        foreach ($this->members as $member) {
            $member->setRelation('members', $member->allMembersRecursive());
        }
        return $members;
    }

    /**
     * 取得所有成員 (包含遞迴子成員) 的完整 User 模型集合
     *
     * @return \Illuminate\Support\Collection
     *
     * 用法：
     * $members = User::find(43)->allMembers();
     */
    public function allMembers()
    {
        // 呼叫 getAllMemberIds() 取得所有成員的 id
        // 再用 map 把每個 id 轉換成 User 模型
        return $this->getAllMemberIds()->map(function ($id) {
            return User::find($id);
        });
    }

    /**
     * 取得所有成員 (包含遞迴子成員) 的 id 陣列
     *
     * @return array
     *
     * 用法：
     * $memberIds = User::find(43)->allMemberIds();
     */
    public function allMemberIds()
    {
        // 呼叫 getAllMemberIds() 預設用 'id'
        // 最後轉換成 array
        return $this->getAllMemberIds()->toArray();
    }

    /**
     * 取得所有成員 (包含遞迴子成員) 的 account_id 陣列
     *
     * @return array
     *
     * 用法：
     * $accountIds = User::find(43)->allMemberAccountIds($self);
     * $self: 是否包含自己(預設 false)
     */
    public function allMemberAccountIds($self = false)
    {

        // 呼叫 getAllMemberIds() 並指定用 'account_id'
        // 最後轉換成 array
        return $this->getAllMemberAccountIds($self)->toArray();
    }

    /**
     * 遞迴取得所有成員 (包含子成員、子子成員...) 的 account_id
     *
     * @return \Illuminate\Support\Collection
     *
     * 用法：
     * $accountIds = User::find(43)->getAllMemberAccountIds();
     */
    private function getAllMemberAccountIds($self = false)
    {
        // 建立一個空的 Collection，用來存放成員的 account_id，且先新增自己
        if ($self) {
            $accountIds = collect([$this->account_id]);
        } else {
            $accountIds = collect();
        }

        // 遍歷當前使用者的所有 members 關聯
        foreach ($this->members as $member) {
            // 1. 先把這個成員的 account_id 放進集合
            $accountIds->push($member->account_id);

            // 2. 遞迴呼叫該成員的 getAllMemberAccountIds()
            //    把子成員的 account_id 也抓進來
            $accountIds = $accountIds->merge($member->getAllMemberAccountIds());
        }

        // 3. 移除重複的值，確保回傳唯一的 account_id 集合
        return $accountIds->unique();
    }


    /**
     * 遞迴取得所有成員 (包含子成員、子子成員...) 的 id 或 account_id
     *
     * @param string $type 指定要抓的欄位 ('id' 或 'account_id')
     * @return \Illuminate\Support\Collection
     */
    private function getAllMemberIds($type = 'id')
    {
        // 建立一個空的 Collection 用來存放成員的 id/account_id
        $memberIds = collect();

        // 遍歷當前使用者的所有 members 關聯
        // pluck($type) 會取出指定欄位 (id 或 account_id)
        foreach ($this->members()->pluck($type) as $memberValue) {
            // 1. 先把這個成員的 id/account_id 放進集合
            $memberIds->push($memberValue);

            // 2. 根據 type 找到對應的 User 模型
            if ($type === 'id') {
                // 如果是 id，用 find() 查詢
                $member = User::find($memberValue);
            } else {
                // 如果是 account_id，用 where() 查詢
                $member = User::where($type, $memberValue)->first();
            }

            // 3. 如果找到該成員，遞迴呼叫 getAllMemberIds()
            //    把子成員也抓進來
            if ($member) {
                $memberIds = $memberIds->merge($member->getAllMemberIds($type));
            }
        }

        // 4. 移除重複的值，確保回傳唯一的 id/account_id 集合
        return $memberIds->unique();
    }


    /**
     * 取得完整的員工資料 (包含角色、權限、區域、個人、部門)
     */
    public function getFullProfile(): array
    {
        $person = $this->person;
        $department_id = $person && $person->department ? $person->department->dept_id : null;
        $department = $person && $person->department ? $person->department->dept_name : null;


        $areas = $this->areaDetails->map(function ($area) {
            return [
                'area_no'   => $area->area_no,
                'area_name' => $area->area_name,
                'area_short' => $area->area_short,
            ];
        })->toArray();

        return [
            // 'user' => $this->toArray(), // 轉成 array，不回傳 Eloquent 物件
            'account_id'  => $this->account_id,
            'name'        => $this->name,
            'department_id' => $department_id,                  // 部門 ID
            'department'  => $department,                            // 部門名稱
            'areas'       => $areas,
            'roles'       => $this->roles->pluck('name')->toArray(),
            // 'permissions' => $this->getAllPermissions()->pluck('name')->toArray(),
        ];
    }


    /**
     * 靜態方法：用 ID 直接取完整資料
     */
    public static function findFullProfile($id): ?array
    {
        $employee = self::with(['roles', 'permissions', 'areas', 'person.department'])
            ->find($id);

        return $employee ? $employee->getFullProfile() : null;
    }
    /**
     * 靜態方法：用 account_id 直接取完整資料
     */
    public static function findFullProfileByAccountId(string $accountId): ?array
    {
        $employee = self::with(['roles', 'permissions', 'areas', 'person.department'])
            ->where('account_id', $accountId)
            ->first();

        return $employee ? $employee->getFullProfile() : null;
    }

    public function getDepartmentName()
    {
        if (!$this->person) {
            return '';
        }
        return optional($this->person->department)->dept_name ?? '';
    }

    public static function getAllAcountName()
    {
        return self::pluck('name', 'account_id')
            ->toArray();
    }

    public static function getAllAcountID()
    {
        return self::pluck('id', 'account_id')
            ->toArray();
    }

    public function isSuperAdmin()
    {
        return $this->hasRole('超級管理員');
    }

    public function isAccounting()
    {
        return $this->person?->dept_id &&
            in_array($this->person->dept_id, T8Department::getAllChildrenIdsByName('會計暨主計處'));
    }

    public function isDepartByName($departmentName)
    {
        return $this->person?->dept_id &&
            in_array($this->person->dept_id, T8Department::getAllChildrenIdsByName($departmentName));
    }

    public function isDepartmentMember($deptName)
    {
        if (!$this->person) {
            return false;
        }

        $deptIds = T8Department::getAllChildrenIdsByName($deptName);
        return in_array($this->person->dept_id, $deptIds);
    }
// app/Models/User.php


    /**
     * 取得擁有指定角色的所有在職員工 account_id
     *
     * @param string $roleName 角色名稱
     * @param bool $activeOnly 是否只抓在職人員 (預設 true)
     * @return array
     *
     * 用法：
     * // 取得所有在職的「業務」
     * $accountIds = User::getAccountIdsByRole('業務');
     *
     * // 取得所有「超級管理員」(包含離職)
     * $accountIds = User::getAccountIdsByRole('超級管理員', false);
     */
    public static function getAccountIdsByRole(string $roleName, bool $activeOnly = true): array
    {
        $query = self::role($roleName); // Spatie 提供的 role scope

        if ($activeOnly) {
            $query->active(); // 只抓在職人員
        }

        return $query->pluck('account_id')->toArray();
    }

    /**
     * 取得指定部門下所有在職員工的 account_id
     *
     * @param string $departmentName 部門名稱
     * @param bool $strict 是否嚴格比對 (預設 false,使用 LIKE 查詢)
     * @return array
     *
     * 用法：
     * // LIKE 查詢 (預設)
     * $accountIds = User::getAccountIdsByDepartment('工事部');
     *
     * // 嚴格查詢
     * $accountIds = User::getAccountIdsByDepartment('工事部', true);
     */
    public static function getAccountIdsByDepartment(string $departmentName, bool $strict = true): array
    {
        // 1. 根據模式取得部門 ID
        if ($strict) {
            // 嚴格比對: 使用 getAllChildrenIdsByName (包含子部門)
            $deptIds = T8Department::getAllChildrenIdsByName($departmentName);
        } else {
            // 模糊比對: 使用 LIKE 查詢
            $deptIds = T8Department::where('dept_name', 'LIKE', "%{$departmentName}%")
                ->pluck('dept_id')
                ->toArray();
        }

        if (empty($deptIds)) {
            return [];
        }

        // 2. 查詢該部門下所有在職員工的 account_id
        return self::whereHas('person', function ($query) use ($deptIds) {
            $query->whereIn('dept_id', $deptIds)
                ->whereNull('dimission_date'); // 只抓在職人員
        })->pluck('account_id')->toArray();
    }



    public static function getByDepartment(string $departmentName)
    {
        $deptIds = T8Department::getAllChildrenIdsByName($departmentName);
        if (empty($deptIds)) {
            return [];
        }
        return self::whereHas('person', function ($query) use ($deptIds) {
            $query->whereIn('dept_id', $deptIds)
                ->whereNull('dimission_date');
        })
            ->select('id', 'account_id', 'name', 'area_no')
            ->with([
                'person.department',
                'person.post',
                'area'
            ])
            ->get()
            ->mapWithKeys(function ($user) {
                return [
                    $user->account_id => [
                        'id' => $user->id,
                        'account_id' => $user->account_id,
                        'name' => $user->name,
                        'dept_id' => $user->person?->dept_id,
                        'dept_name' => $user->person?->department?->dept_name,
                        'post_id' => $user->person?->post_id,
                        'post_name' => $user->person?->post?->post_name,
                        'area_no' => $user->area_no,
                        'area_name' => $user->area?->area_short,
                    ]
                ];
            });
    }

    public static function getAllUsers()
    {
        return self::select('id', 'account_id', 'name', 'area_no')
            ->with([
                'person.department',
                'person.post',
                'area'
            ])
            ->get()
            ->mapWithKeys(function ($user) {
                return [
                    $user->account_id => [
                        'id' => $user->id,
                        'account_id' => $user->account_id,
                        'name' => $user->name,
                        'dept_id' => $user->person?->dept_id,
                        'dept_name' => $user->person?->department?->dept_name,
                        'post_id' => $user->person?->post_id,
                        'post_name' => $user->person?->post?->post_name,
                        'area_no' => $user->area_no,
                        'area_name' => $user->area?->area_short,
                    ]
                ];
            });
    }


    public static function getAllUsersWithDepartment($columns = ['account_id', 'name'])
    {
        return self::select($columns)
            ->with([
                'person' => function ($q) {
                    $q->withoutGlobalScope('active');
                },
                'person.department'
            ])
            ->get()
            ->mapWithKeys(function ($user) {
                return [
                    $user->account_id => [
                        'account_id' => $user->account_id,
                        'name' => $user->name,
                        'dept_id' => $user->person?->dept_id,
                        'dept' => $user->person?->department?->dept_name,
                    ]
                ];
            });
    }
    /**
     * 取得該使用者的單一區域代碼（users.area_no）
     */
    public function getAreaCode(): ?string
    {
        return $this->area_no;
    }

    /**
     * 靜態方法：用 account_id 直接取得 users 表的 area_no
     */
    public static function getAreaCodeByAccountId(string $accountId): ?string
    {
        return self::where('account_id', $accountId)->value('area_no');
    }
}
