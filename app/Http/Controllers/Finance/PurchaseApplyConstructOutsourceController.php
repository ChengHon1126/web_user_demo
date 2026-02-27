<?php
/*
    安裝發包合約報銷
    @author Eric
    @date 2025-10-03
*/

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;

use App\Actions\Common\OldWms;
use App\Models\BPM\EkpConstructOutsourceMain;
use App\Models\BPM\SysOrgElement;
use App\Models\T8\SalSalesOrder;
use App\Models\T8\ComBusinessPartner;
use App\Models\T8\ComPerson;
use App\Models\T8\CapUserRoles;




class PurchaseApplyConstructOutsourceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.11003.view',    only: ['index']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '安裝發包合約報銷',
            'stitle' => '安裝發包合約報銷',
            'main' => 'finance',
            'sub' => 'purchase_apply_construct_outsource',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'data' => [
                'detail' => OldWms::get_link('purchase-apply-construct-outsource-detail-index.php') . '&id=', // 舊網址連結
            ],
        ]);
    }


    public function data(Request $request)
    {
        $user = Auth::user();
        $userId = $user->account_id;
        // ddd($user);
        // exit;

        // -----------------
        // 權限過濾
        // -----------------
        // $specialDepts = ['220', '20', '210', '50', '610', 'A203', 'A20', 'A110', 'A2012', 'A5012'];
        // $userDeptId = $this->accountidToDepartIdT8($userId);
        // // 預設權限清單為 null
        // $applicantFdIds = null;

        // // 如果不是特權使用者，才進行權限過濾
        // if ($userId !== 'M0122' && !in_array($userDeptId, $specialDepts)) {
        //     $applicantFdIds = $this->getAuthorityFdIds($userId);

        //     // 沒有權限 → 直接回空陣列
        //     if (empty($applicantFdIds)) {
        //         return response()->json([]);
        //     }
        // }

        // -----------------
        // 批量查部門/申請人名稱
        // -----------------
        $id2name = SysOrgElement::pluck('fd_name', 'fd_id')->toArray();

        // -----------------
        // 取得資料 (Eloquent + join + 搜尋 SQL 過濾)
        // -----------------
        $data_query = EkpConstructOutsourceMain::query()
            ->join('km_review_main', 'ekp_construct_outsource_main.fd_id', '=', 'km_review_main.fd_id')
            ->where('km_review_main.doc_status', 30)
            ->where(function ($q) {
                $q->where('ekp_construct_outsource_main.fd_status', 1)
                    ->orWhereNull('ekp_construct_outsource_main.fd_status');
            })
            ->orderByDesc('km_review_main.doc_publish_time')
            ->select('ekp_construct_outsource_main.*', 'km_review_main.doc_publish_time');

        // ✨ 權限過濾條件放在這裡
        if (isset($applicantFdIds) && !empty($applicantFdIds)) {
            $data_query->whereIn('ekp_construct_outsource_main.fd_applicant', $applicantFdIds);
        }

        $data_all = $data_query->get();

        // -----------------
        // 批量查客戶
        // -----------------
        $contract_nos = $data_all->pluck('fd_contract_no')->unique()->toArray();
        $customer_map = [];
        if (!empty($contract_nos)) {
            $customer_map = salSalesOrder::from('salSalesOrder as Detail')
                ->select('Detail.BillNo', 'customer.BizPartnerId', 'customer.BizPartnerName')
                ->join('salSalesOrder as Main', 'Main.BillNo', '=', 'Detail.BillNo')
                ->join('comBusinessPartner as customer', 'Main.BizPartnerId', '=', 'customer.BizPartnerId')
                ->whereIn('Detail.BillNo', $contract_nos)
                ->distinct()
                ->get()
                ->keyBy('BillNo')
                ->map(function ($item) {
                    return [
                        'BizPartnerId' => $item->BizPartnerId,
                        'BizPartnerName' => $item->BizPartnerName,
                    ];
                })
                ->toArray();
        }

        // -----------------
        // 批量查供應商
        // -----------------
        $supplier_ids = $data_all->pluck('fd_supplier_company_tax_id')->unique()->toArray();
        $supplier_map = [];
        if (!empty($supplier_ids)) {
            $supplier_map = ComBusinessPartner::whereIn('BizPartnerId', $supplier_ids)
                ->pluck('BizPartnerName', 'BizPartnerId')
                ->toArray();
        }

        // -----------------
        // 組裝資料
        // -----------------
        $result = $data_all->map(function ($row) use ($id2name, $customer_map, $supplier_map) {
            $contract_no = $row->fd_contract_no;
            $customer_id = $customer_map[$contract_no]['BizPartnerId'] ?? '';
            $customer_name = $customer_map[$contract_no]['BizPartnerName'] ?? '';
            $supplier_name = $supplier_map[$row->fd_supplier_company_tax_id] ?? '';
            return [
                'fd_id' => $row->fd_id,
                'fd_contract_no' => $contract_no,
                'fd_department_name' => $id2name[$row->fd_department] ?? '',
                'fd_applicant_name' => $id2name[$row->fd_applicant] ?? '',
                'fd_construction_total_fee' => $row->fd_construction_total_fee,
                'doc_publish_time' => date('Y-m-d', strtotime($row->doc_publish_time)),
                'customer_display' => $customer_id . '<br/>' . $customer_name,
                'contract_supplier_display' => $contract_no . '<br/>' . $supplier_name,
            ];
        })->toArray();

        return response()->json($result);
    }
    /**
     * 查 T8 capUserRoles 角色成員
     */
    private function findUserIdsFromT8Role(string $roleId): array
    {
        return CapUserRoles::where('RoleId', $roleId)
            ->pluck('UserId')
            ->toArray();
    }
    /**
     * 取得使用者在 BPM 系統中可授權的 fd_id 名單
     */
    private function getAuthorityFdIds(string $userId): array
    {
        // 1️⃣ 先找出使用者所屬部門（可能是多部門）
        $peopleIds = $this->getAllMembersUnderDept($userId);

        if (empty($peopleIds)) {
            return [];
        }

        // 2️⃣ 把 T8 的 PersonId 換成 BPM 的 fd_id
        return \App\Models\BPM\SysOrgElement::whereIn('fd_no', $peopleIds)
            ->pluck('fd_id')
            ->toArray();
    }
    /**
     * 取得使用者部門下所有人的 PersonId（T8）
     */
    private function getAllMembersUnderDept(string $userId): array
    {
        // 特殊使用者 M0455 → 固定授權多個部門
        if ($userId === 'M0455') {
            $deptList = [
                '610',
                '311',
                '3111',
                '3112',
                '3113',
                '312',
                '3121',
                '3122',
                '3123',
                '5012',
                'A503',
                'A5032',
                'A5033',
                'A5035',
                'A505',
                'A5052',
                'A5053',
                'A5055',
                'A5012',
                'A5083'
            ];

            return ComPerson::whereIn('DeptId', $deptList)
                ->pluck('PersonId')
                ->toArray();
        }

        // 如果是 ASSISTANTS 角色 → 查該角色所有人的部門
        if (in_array($userId, $this->findUserIdsFromT8Role('ASSISTANTS'))) {
            // 假設你有一個 findAllDeptUnderArea($userId) 的對應方法
            $allDeptIds = $this->findAllDeptUnderArea($userId);

            if (empty($allDeptIds)) {
                return [];
            }

            return ComPerson::whereIn('DeptId', $allDeptIds)
                ->pluck('PersonId')
                ->toArray();
        }

        // 預設 → 查自己部門底下所有人
        $deptId = $this->accountidToDepartIdT8($userId);
        if (!$deptId) {
            return [];
        }

        return ComPerson::where('DeptId', $deptId)
            ->pluck('PersonId')
            ->toArray();
    }
    /**
     * 取得使用者在 T8 的部門代碼
     */
    private function accountidToDepartIdT8(string $accountId): ?string
    {
        return ComPerson::where('PersonId', $accountId)->value('DeptId');
    }
    /**
     * 查使用者管轄區域下所有部門 (ASSISTANTS)
     */
    private function findAllDeptUnderArea(string $userId): array
    {
        // 查 capUserRoles 是否有 ASSISTANTS 角色
        $roleIds = $this->findUserIdsFromT8Role('ASSISTANTS');
        if (!in_array($userId, $roleIds)) {
            return [];
        }

        // 查該使用者底下所有部門
        // 如果只需要單一部門 ID
        $deptId = ComPerson::where('PersonId', $userId)->value('DeptId');
        return $deptId ? [$deptId] : []; // 包成陣列，保持原本 getAllMembersUnderDept 回傳陣列
    }
}
