<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserDataService
{
    // 取得完整使用者列表
    public function getUserListData(): array
    {
        $T8users = $this->getT8Users();
        $users = $this->getUsers();
        $fusers = [];

        // 處理所有 T8 人員
        foreach ($T8users as $t8) {
            $fusers[] = $this->formatT8User($t8, $users);
        }

        // 處理僅在 users 表中的外部人員
        foreach ($users as $user) {
            if (!$T8users->firstWhere('person_id', $user->account_id)) {
                $fusers[] = $this->formatExternalUser($user);
            }
        }

        // 排序：未建檔的排在最前面
        usort($fusers, function ($a, $b) {
            if ($a['is_create'] !== $b['is_create']) {
                return $a['is_create'] <=> $b['is_create'];
            }
        });
        return $fusers;
    }

    // 取得 T8 人員資料
    private function getT8Users()
    {
        return DB::table('t8_person as a')
            ->select(
                'a.person_id',
                'a.person_name',
                'b.post_name',
                'c.dept_name',
                'a.dimission_date',
                'd.person_name as created_by',
                'g.person_name as t8_updated_by',
                'a.created_at',
                'a.updated_at as t8_updated_at',
                'a.sex',
                DB::raw('GROUP_CONCAT(f.area_short) as areas')
            )
            ->leftJoin('t8_post as b', 'b.post_id', '=', 'a.post_id')
            ->leftJoin('t8_department as c', 'c.dept_id', '=', 'a.dept_id')
            ->leftJoin('t8_person as d', 'd.person_id', '=', 'a.created_by')
            ->leftJoin('users_area as e', 'e.account_id', '=', 'a.person_id')
            ->leftJoin('area as f', 'f.area_no', '=', 'e.area_no')
            ->leftJoin('t8_person as g', 'g.person_id', '=', 'a.updated_by')
            ->orderBy('a.person_id', 'asc')
            ->whereNull('a.deleted_at')
            ->groupBy('a.person_id')
            ->get();
    }

    // 取得系統使用者資料
    private function getUsers()
    {
        return User::select([
            'id',
            'account_id',
            'name',
            'leader_id',
            'is_sales',
            'is_warehouse',
            'is_surveyor',
            'is_maintenance',
            'created_at',
            'updated_at',
            'area_no',
            DB::raw('(SELECT name FROM users AS a WHERE a.id = users.updated_by) AS updated_by'),
        ])
            ->with([
                'roles',
                'leader' => function ($query) {
                    $query->select('users.id', 'users.name', 'users.account_id')
                        ->leftJoin('t8_person', 't8_person.person_id', '=', 'users.account_id')
                        ->addSelect('t8_person.dimission_date as leader_dimission_date');
                },
                'area',
            ])
            ->get()
            ->keyBy('account_id');
    }

    // 格式化 T8 人員資料
    private function formatT8User($t8, $users): array
    {
        $user = $users->get($t8->person_id);
        $isCreate = !is_null($user);

        return [
            'id'             => $user->id ?? null,
            'account_id'     => $t8->person_id,
            'area_name'      => $user->area->area_short ?? '',
            'sex'            => $t8->sex,
            'person_name'    => $t8->person_name,
            'post_name'      => $t8->post_name,
            'dept_name'      => $t8->dept_name,
            'leader'         => $this->formatLeader($user),
            'dimission_date' => $t8->dimission_date,
            'created_by'     => $t8->created_by ?: '正航管理員',
            'created_at'     => $t8->created_at ? date('Y-m-d H:i', strtotime($t8->created_at)) : '',
            'roles'          => $user ? $user->roles->pluck('name', 'id')->toArray() : [],
            'roles_str'      => $user ? $user->roles->pluck('name')->join(', ') : '',
            'areas'          => $t8->areas,
            'is_create'      => $isCreate,
            'is_external'    => false,
            'is_sales'       => $user->is_sales ?? 0,
            'is_warehouse'   => $user->is_warehouse ?? 0,
            'is_surveyor'    => $user->is_surveyor ?? 0,
            'is_maintenance' => $user->is_maintenance ?? 0,
            't8_updated_by'  => $t8->t8_updated_by ?? '',
            't8_updated_at'  => $t8->t8_updated_at ? date('Y-m-d H:i', strtotime($t8->t8_updated_at)) : '',
            'updated_by'     => $user->updated_by ?? '',
            'updated_at'     => $user?->updated_at ? date('Y-m-d H:i', strtotime($user->updated_at)) : '',
        ];
    }

    // 格式化外部人員資料
    private function formatExternalUser($user): array
    {
        return [
            'id'             => $user->id,
            'account_id'     => $user->account_id,
            'sex'            => null,
            'person_name'    => $user->name,
            'post_name'      => null,
            'dept_name'      => null,
            'leader'         => $user->leader ? [
                'id'         => $user->leader->id,
                'name'       => $user->leader->name,
                'account_id' => $user->leader->account_id,
            ] : null,
            'dimission_date'       => null,
            'created_by'           => '',
            'created_at'           => $user->created_at,
            'roles'                => $user->roles->pluck('name', 'id')->toArray(),
            'roles_str'            => $user->roles->pluck('name')->join(', '),
            'areas'                => null,
            'is_create'            => true,
            'is_external'          => true,
            'is_sales'             => $user->is_sales,
            'is_warehouse'         => $user->is_warehouse,
            'is_surveyor'          => $user->is_surveyor,
            'is_maintenance'       => $user->is_maintenance,
            'updated_by'           => $user->updated_by ?? '',
            'updated_at'           => $user?->updated_at ? date('Y-m-d H:i', strtotime($user->updated_at)) : '',
        ];
    }

    // 格式化主管資料
    private function formatLeader($user): ?array
    {
        if (!$user || !$user->leader) {
            return null;
        }

        return [
            'id'               => $user->leader->id,
            'name'             => $user->leader->name,
            'account_id'       => $user->leader->account_id,
            'dimission_date'   => $user->leader->leader_dimission_date ?? null,
        ];
    }
}