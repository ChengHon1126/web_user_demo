<?php

namespace App\Services\utils;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DepartmentRoleService
{
    /**
     * 檢查是否為資訊部人員
     */
    public function checkIsInformationDepartment($userId)
    {
        try {
            $result = DB::connection('T8_online')
                ->table('comPerson')
                ->where('PersonId', $userId)
                ->value('DeptId');
                
            return $result === 'A203';
        } catch (\Exception $e) {
            Log::error('檢查資訊部人員時發生錯誤: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 檢查是否為處長
     */
    public function checkIsDirector($userId)
    {
        try {
            $directorDepts = ['A502', 'A503', 'A505', 'A506', 'A508', 'A507'];
            
            $result = DB::connection('T8_online')
                ->table('comDepartment')
                ->whereIn('DeptId', $directorDepts)
                ->where('LeaderId', $userId)
                ->exists();
                
            return $result;
        } catch (\Exception $e) {
            Log::error('檢查處長身份時發生錯誤: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 檢查是否為契約經理
     */
    public function checkIsContractManager($userId)
    {
        try {
            $areaContractDeptIds = ['A5022', 'A5033', 'A5053', 'A5063', 'A5082', 'A5073'];
            $managerPostIds = ['0010', '0085'];
            
            $result = DB::connection('T8_online')
                ->table('comPerson')
                ->where('PersonId', $userId)
                ->whereIn('DeptId', $areaContractDeptIds)
                ->whereIn('PostId', $managerPostIds)
                ->exists();
                
            return $result;
        } catch (\Exception $e) {
            Log::error('檢查契約經理身份時發生錯誤: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 檢查是否為工務行政專員
     */
    public function checkIsAssistant($userId)
    {
        try {
            $result = DB::connection('T8_online')
                ->table('comPerson')
                ->where('PersonId', $userId)
                ->where('PostId', '0036')
                ->exists();
                
            return $result;
        } catch (\Exception $e) {
            Log::error('檢查工務行政專員身份時發生錯誤: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 根據地區和角色獲取部門ID
     */
    public function getDeptIdByAreaAndRole($areaCode, $roleName)
    {
        $areaCode = strtoupper($areaCode);
        
        // 地區代碼標準化
        $areaMapping = [
            '宜蘭' => 'Y', '宜花' => 'Y',
            '北區' => 'N',
            '桃竹' => 'T', '桃竹區' => 'T',
            '中區' => 'C',
            '嘉南' => 'J', '嘉南區' => 'J',
            '高屏' => 'K', '高屏區' => 'K'
        ];
        
        $areaCode = $areaMapping[$areaCode] ?? $areaCode;

        $roleMapping = [
            '處長' => [
                'Y' => 'A502', 'N' => 'A503', 'T' => 'A505',
                'C' => 'A506', 'J' => 'A508', 'K' => 'A507'
            ],
            '保養經理' => [
                'Y' => 'A5023', 'N' => 'A5035', 'T' => 'A5055',
                'C' => 'A5065', 'J' => 'A5083', 'K' => 'A5075'
            ],
            '工事經理' => [
                'Y' => 'A5023', 'N' => 'A5032', 'T' => 'A5052',
                'C' => 'A5062', 'J' => 'A5083', 'K' => 'A5072'
            ],
            '契約經理' => [
                'Y' => 'A5022', 'N' => 'A5033', 'T' => 'A5053',
                'C' => 'A5063', 'J' => 'A5082', 'K' => 'A5073'
            ]
        ];

        return $roleMapping[$roleName][$areaCode] ?? null;
    }

    /**
     * 根據部門ID獲取領導者ID
     */
    public function getLeaderIdByDeptId($deptId)
    {
        if (empty($deptId)) {
            return null;
        }

        try {
            $result = DB::connection('T8_online')
                ->table('comDepartment')
                ->where('DeptId', $deptId)
                ->value('LeaderId');
                
            return $result;
        } catch (\Exception $e) {
            Log::error('根據部門ID獲取領導者時發生錯誤: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 根據部門ID和角色獲取領導者ID
     */
    public function getLeaderIdByDeptIdAndRole($deptId, $roleName = null)
    {
        if (!$roleName || $roleName === '處長') {
            return $this->getLeaderIdByDeptId(substr($deptId, 0, 4));
        }

        $deptIdPrefix = substr($deptId, 0, 4);
        
        $roleDeptMapping = [
            '保養經理' => [
                'A502' => 'A5023', 'A503' => 'A5035', 'A505' => 'A5055',
                'A506' => 'A5065', 'A508' => 'A5083', 'A507' => 'A5075'
            ],
            '工事經理' => [
                'A502' => 'A5023', 'A503' => 'A5032', 'A505' => 'A5052',
                'A506' => 'A5062', 'A508' => 'A5083', 'A507' => 'A5072'
            ],
            '契約經理' => [
                'A502' => 'A5022', 'A503' => 'A5033', 'A505' => 'A5053',
                'A506' => 'A5063', 'A508' => 'A5082', 'A507' => 'A5073'
            ]
        ];

        $targetDeptId = $roleDeptMapping[$roleName][$deptIdPrefix] ?? null;
        
        if ($roleName === '工事部經理') return $this->getLeaderIdByDeptId('A5012');
        if ($roleName === '營銷副總') return $this->getLeaderIdByDeptId('A50');
        
        return $targetDeptId ? $this->getLeaderIdByDeptId($targetDeptId) : null;
    }

    /**
     * 根據人員ID獲取領導者ID
     */
    public function getLeaderIdByUserId($userId)
    {
        if (empty($userId)) {
            return null;
        }

        try {
            // 先獲取人員的部門ID
            $deptId = DB::connection('T8_online')
                ->table('comPerson')
                ->where('PersonId', $userId)
                ->value('DeptId');

            if (!$deptId) {
                return null;
            }

            // 獲取部門領導者ID
            $leaderId = $this->getLeaderIdByDeptId($deptId);

            // 如果領導者是自己，則向上找上級部門
            while ($leaderId === $userId) {
                $parentDeptId = $this->getParentDeptIdByUserId($deptId);
                if (!$parentDeptId) break;
                
                $leaderId = $this->getLeaderIdByDeptId($parentDeptId);
                if (!$leaderId) break;
                
                $deptId = $parentDeptId;
            }

            return $leaderId;
        } catch (\Exception $e) {
            Log::error('根據人員ID獲取領導者時發生錯誤: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 獲取上級部門ID
     */
    public function getParentDeptIdByUserId($deptId)
    {
        try {
            $result = DB::connection('T8_online')
                ->table('comDepartment')
                ->where('DeptId', $deptId)
                ->value('ParentDeptId');
                
            return $result;
        } catch (\Exception $e) {
            Log::error('獲取上級部門ID時發生錯誤: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 根據地區和角色獲取領導者ID
     */
    public function getLeaderIdByAreaAndRole($areaCode, $roleName)
    {
        $deptId = $this->getDeptIdByAreaAndRole($areaCode, $roleName);
        return $this->getLeaderIdByDeptId($deptId);
    }

    /**
     * 根據地區和角色獲取領導者完整資訊
     */
    public function getLeaderInfoByAreaAndRole($areaCode, $roleName)
    {
        $deptId = $this->getDeptIdByAreaAndRole($areaCode, $roleName);
        $leaderId = $this->getLeaderIdByDeptId($deptId);
        
        if (!$leaderId) {
            return null;
        }

        $userInfo = $this->getT8UserInfoByUserId($leaderId);
        
        return [
            'leader_id' => $leaderId,
            'leader_name' => $userInfo['PersonName'] ?? '未知',
            'dept_id' => $deptId,
            'dept_name' => $userInfo['DeptName'] ?? '未知部門',
            'depart_code' => $userInfo['DeptId'] ?? '未知代碼'
        ];
    }

    /**
     * 根據部門代碼和角色獲取領導者完整資訊
     */
    public function getLeaderInfoByDeptIdAndRole($deptId, $roleName = null)
    {
        $leaderId = $this->getLeaderIdByDeptIdAndRole($deptId, $roleName);
        
        if (!$leaderId) {
            return null;
        }

        $userInfo = $this->getT8UserInfoByUserId($leaderId);
        
        return [
            'leader_id' => $leaderId,
            'leader_name' => $userInfo['PersonName'] ?? '未知',
            'dept_id' => $deptId,
            'dept_name' => $userInfo['DeptName'] ?? '未知部門',
            'depart_code' => $userInfo['DeptId'] ?? '未知代碼'
        ];
    }

    /**
     * 獲取T8用戶資訊
     */
    public function getT8UserInfoByUserId($userId)
    {
        try {
            $result = DB::connection('T8_online')
                ->table('comPerson as a')
                ->leftJoin('comGroupPerson as gp', 'gp.PersonId', '=', 'a.PersonId')
                ->leftJoin('comDepartment as d', 'd.DeptId', '=', 'a.DeptId')
                ->leftJoin('comPost as r', 'r.PostId', '=', 'a.PostId')
                ->where('a.PersonId', $userId)
                ->select([
                    'gp.PersonName',
                    'r.PostId',
                    'r.PostName',
                    'd.DeptName',
                    'd.DeptId',
                    DB::raw('CONCAT(d.DeptName, \'-\', r.PostName) as department_role_name')
                ])
                ->first();

            return $result ? (array) $result : null;
        } catch (\Exception $e) {
            Log::error('獲取T8用戶資訊時發生錯誤: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 獲取部門下所有人員ID
     */
    public function getUserIdsUnderDeptId($deptId)
    {
        try {
            $result = DB::connection('T8_online')
                ->table('comPerson')
                ->where('DeptId', $deptId)
                ->pluck('PersonId')
                ->toArray();
                
            return $result;
        } catch (\Exception $e) {
            Log::error('獲取部門人員時發生錯誤: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 獲取主管管轄的所有人員ID
     */
    public function getUserIdsUnderDeptIdsByLeaderId($leaderId)
    {
        try {
            // 獲取主管管轄的部門
            $deptIds = DB::connection('T8_online')
                ->table('comDepartment')
                ->where('LeaderId', $leaderId)
                ->where('DeptId', 'like', 'A%')
                ->pluck('DeptId')
                ->toArray();

            if (empty($deptIds)) {
                return [$leaderId];
            }

            // 獲取所有部門下的人員
            $userIds = DB::connection('T8_online')
                ->table('comPerson')
                ->whereIn('DeptId', $deptIds)
                ->pluck('PersonId')
                ->toArray();

            return empty($userIds) ? [$leaderId] : $userIds;
        } catch (\Exception $e) {
            Log::error('獲取主管管轄人員時發生錯誤: ' . $e->getMessage());
            return [$leaderId];
        }
    }
}
