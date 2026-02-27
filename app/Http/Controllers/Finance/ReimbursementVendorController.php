<?php
/*
    費用申請單(廠商)
    @author Zeke
    @date 2025-07-20
*/

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\ReimbursementLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Enums\Finance;
use App\Actions\Common\Table;
use App\Actions\Common\OldWms;
use App\Models\User;
use App\Models\T8Department;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Actions\Common\T8;
use App\Exports\TableExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\OutsourcingContract;
use App\Models\OutsourcingContractDetail;
use App\Models\OutsourcingContractDetailReimbursement;
use App\Models\BPM\EkpConstructOutsourceMain;
use App\Models\WMS\PurchaseApplyConstructOutsourceDetail;

class ReimbursementVendorController extends Controller implements HasMiddleware
{
    // 定義要追蹤的主檔欄位
    private const TRACKED_MAIN_FIELDS = [
        'DeptId',
        'PersonId',
        'BizPartnerId',
        'CurrId',
        'IsContainTax',
        'TaxId',
        'CurrOAmount',
        'OTax',
        'OAmountWithTax',
        'OAmount',
        'LAmountWithTax',
    ];

    // 定義要追蹤的明細欄位
    private const TRACKED_DETAIL_FIELDS = [
        'ProjectId',
        'CU_MaterialId',
        'ItemType',
        'FeeTypeId',
        'FeeTypeGen',
        'MaterialId',
        'MaterialSpec',
        'Remark',
        'UnitId',
        'SQuantity',
        'SPrice',
        'VoucherType',
        'VoucherCount',
        'InvoiceDate',
        'InvoiceId',
        'InvoiceNo',
        'OtherVoucher',
        'TaxId',
        'TaxRate',
        'CurrOAmount',
        'OTax',
        'LTax',
        'OAmountUnWithTax',
        'LAmountUnWithTax',
        'OAmountWithTax',
        'LAmountWithTax',
    ];

    public function __construct(
        protected ReimbursementLogService $logService
    ) {}
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.11002.view',    only: ['index', 'data']),
            new Middleware('permission:menu.11002.create',  only: ['create', 'store']),
            /* new Middleware('permission:menu.11002.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.11002.delete',  only: ['destroy']), */
        ];
    }

    public function index()
    {
        return view("partials.table", [
            'title' => '費用申請單(廠商)',
            'main' => 'finance',
            'sub' => 'reimbursement_vendor',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => false,
            'nsort' => true,
            'create' => '新增',
            'date' => true,
            'dateOption' => [
                'submitted_at' => '提交時間',
                'construction_submit_time' => '工事提交時間',
                'BillDate' => '單據日期',
                'expected_paid_date' => '預計付款日',
                'actual_paid_date' => '實際付款日',
            ],
            'toolbars' => 'pages/finance/reimbursement_vendor/toolbar',
            'data' => [
                'create' => OldWms::get_link_iframe('purchase-apply-create.php'),
                'edit' => OldWms::get_link_iframe('purchase-apply-check.php') . '&BillNo=',
                'paymentList' => OldWms::get_link_iframe('purchase-apply-paid-index.php'),
                'isAccounting' => Auth::user()->isAccounting(), //是否為會計人員
                'isSuperAdmin' => Auth::user()->hasRole('超級管理員'), // 是否為超級管理員
            ]
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $field = $request->input('field', 'submitted_at'); //提交時間
        $type = $request->input('type', 'ALL');
        $dbWMS = DB::connection('wms_old');
        $dbT8 = DB::connection('t8_online');
        $BizPartner = $dbT8->table('comBusinessPartner')
            ->select('BizPartnerId', 'BizPartnerName')
            ->pluck('BizPartnerName', 'BizPartnerId')
            ->toArray();
        $departments = T8Department::pluck('dept_name', 'dept_id')->toArray();
        $users = User::getAllAcountName();
        $user = auth()->user();
        $isAccounting = $user->isAccounting(); //是否為會計人員
        $isSuperAdmin = $user->hasRole('超級管理員'); // 檢查是否為超級管理員
        $isAssistantManager = $user->hasRole('工事助理-組長'); // 檢查是否為工事部-助理組長
        $allMemberAccountIds = $user->allMemberAccountIds(); //所有下屬ID
        if ($isAssistantManager) {
            // 工事部-助理組長,加入工事部的全員
            $assistantUsers = array_merge(
                User::getAccountIdsByDepartment('工事部', false),
                User::getAccountIdsByDepartment('工務部', false),
                User::getAccountIdsByRole('工事助理', false),
            );
            $allMemberAccountIds = array_merge($allMemberAccountIds, $assistantUsers);
        }
        $dataQuery = $dbWMS->table('purchase_apply as a')
            ->leftJoin('purchase_apply_detail as b', 'b.BillNo', '=', 'a.BillNo')
            ->select(
                'a.BillNo', //單號
                'a.BizPartnerId', //供應商ID
                'a.BillDate', //單據日期
                'a.DeptId', //申請部門ID
                'a.PersonId', //報銷人ID
                'a.CreatorId', //創建人ID
                'a.OAmountWithTax', //含稅金額
                'a.IsPriceWithTax', //是否含稅
                'a.TaxId', //稅碼
                DB::raw("CASE a.TaxId
                            WHEN 'ST101' THEN '零稅'
                            WHEN 'ST102' THEN '免稅'
                            WHEN 'ST103' THEN '混稅'
                            WHEN 'ST005' THEN '營業稅5%'
                            ELSE ''
                        END as TaxId"), //稅碼
                DB::raw("CASE WHEN a.expected_paid_date = '0000-00-00 00:00:00' THEN NULL ELSE a.expected_paid_date END as expected_paid_date"), //預計付款日
                DB::raw("CASE WHEN a.actual_paid_date = '0000-00-00 00:00:00' THEN NULL ELSE a.actual_paid_date END as actual_paid_date"), //實際付款日
                DB::raw("GROUP_CONCAT(b.InvoiceNo ORDER BY b.RowCode DESC SEPARATOR ', ') as InvoiceNos"), //發票號碼
                DB::raw("GROUP_CONCAT(b.ProjectId ORDER BY b.RowCode DESC SEPARATOR ', ') as ProjectIds"), //合約號
                DB::raw("GROUP_CONCAT(b.CU_MaterialId ORDER BY b.RowCode DESC SEPARATOR ', ') as CU_MaterialId"), //作番號
                DB::raw("CASE a.CurrId
                            WHEN 'TWD' THEN '台幣'
                            WHEN 'RMB' THEN '人民幣'
                            WHEN 'USD' THEN '美元'
                            WHEN 'JPY' THEN '日幣'
                            ELSE ''
                        END as CurrId"), //幣別
                DB::raw("CASE a.CurrentState
                            WHEN '0' THEN '草稿'
                            WHEN '1' THEN '審核中'
                            WHEN '2' THEN '通過'
                            WHEN '3' THEN '作廢'
                            WHEN '5' THEN '退回'
                            ELSE '結案'
                        END AS CurrentState"), //流程狀態
                'a.CurrentState as CurrentStateCode', //流程狀態代碼
                DB::raw("CASE
                    WHEN a.submitted_at IS NOT NULL
                         AND a.submitted_at != '0000-00-00 00:00:00'
                        THEN DATE(a.submitted_at)
                    ELSE NULL
                END as submitted_at"),
                DB::raw("CASE
                    WHEN a.construction_submit_time IS NOT NULL
                         AND a.construction_submit_time != '0000-00-00 00:00:00'
                        THEN DATE(a.construction_submit_time)
                    ELSE NULL
                END as construction_submit_time"),
                'a.is_outsource as HasOutsourceContract', //是否為外包承攬合約
            )
            ->when($type !== 'ALL', function ($query) use ($type) {
                $query->where('a.CurrentState', $type);
            })
            ->when(!$isSuperAdmin && !$isAccounting, function ($query) use ($user, $allMemberAccountIds) {
                // 非會計人員，只能看到自己的單據
                $query->where(function ($q) use ($user, $allMemberAccountIds) {
                    $q->where('a.CreatorId', $user->account_id); //創建人
                    $q->orWhere('a.PersonId', $user->account_id); //報銷人
                    $q->orWhereIn('a.CreatorId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.PersonId', $allMemberAccountIds); //下屬
                });
            })
            ->when(!$isSuperAdmin && $isAccounting, function ($query) use ($user, $allMemberAccountIds) {
                // 會計人員，可以看到審核中和退回的單據
                $query->where(function ($q) use ($user, $allMemberAccountIds) {
                    $q->whereNotIn('a.CurrentState', ['0']); // 處理草稿都顯示
                    $q->orWhere('a.CreatorId', $user->account_id); //自己的單據
                    $q->orWhere('a.PersonId', $user->account_id); //自己的單據
                    $q->orWhereIn('a.CreatorId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.PersonId', $allMemberAccountIds); //下屬
                });
            })
            ->groupBy(
                'a.BillNo',
                'a.BizPartnerId',
                'a.BillDate',
                'a.DeptId',
                'a.PersonId',
                'a.CreatorId',
                'a.CurrId',
                'a.TaxId',
                'a.IsPriceWithTax',
                'a.OAmountWithTax',
                'a.expected_paid_date',
                'a.actual_paid_date',
                'a.CurrentState',
                'a.construction_submit_time',
                'a.submitted_at',
                'a.is_outsource',
            )
            ->orderBy('a.BillDate', 'desc');
        // 篩選日期
        $dataQuery
            ->when(!empty($start), function ($query) use ($start, $field) {
                $query->where($field, '>=', $start);
            })
            ->when(!empty($end), function ($query) use ($end, $field) {
                $query->where($field, '<=', $end);
            });
        $data = $dataQuery->get();

        foreach ($data as $row) {
            $row->BizPartnerName = $BizPartner[$row->BizPartnerId] ?? '';
            $row->ApplicantName = $users[$row->PersonId] ?? '';
            $row->CreatorName = $users[$row->CreatorId] ?? '';
            $row->DeptName = $departments[$row->DeptId] ?? '';
        }

        return response()->json($data);
    }

    private function buildDetailExcel(array $billNos, string $savePath): void
    {
        $today = date('Y年 m月 d日');

        $dbWMS = DB::connection('wms_old');
        $dbT8  = DB::connection('t8_online');

        $templatePath = resource_path('templates/payment_details.xlsx');
        if (!file_exists($templatePath)) {
            throw new \RuntimeException('payment_details.xlsx 範本不存在');
        }

        $reader = IOFactory::createReader('Xlsx');
        $spreadsheet = $reader->load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        $row = 5;
        foreach ($billNos as $BillNo) {
            if ($row > 10) {
                $sheet->insertNewRowBefore($row, 1);
                $sheet->mergeCells("I{$row}:J{$row}");
                $sheet->mergeCells("G{$row}:H{$row}");
            }

            $apply = $dbWMS->table('purchase_apply')
                ->select('BillNo', 'BizPartnerId', 'OAmountWithTax', 'PersonId', 'DeptId')
                ->where('BillNo', $BillNo)
                ->first();
            if (!$apply) {
                $row++;
                continue;
            }
            $dept = $dbT8->table('comDepartment')
                ->where('DeptId', $apply->DeptId)
                ->where('DeptId', '!=', '0001')
                ->first();
            $user_name = User::getNameByAccountId($apply->PersonId);
            $deptName = $dept->DeptName ?? '';
            // 供應商銀行資訊
            $bankInfo = $dbT8->table('comSupplierAccountSetting as S')
                ->leftJoin('comBank', 'S.BankId', '=', 'comBank.BankId')
                ->select('S.BankId', 'S.BankAccount', 'comBank.BankName', 'S.AccountName')
                ->where('S.BizPartnerId', $apply->BizPartnerId)
                ->first();

            $sheet->setCellValue("A{$row}", $apply->BillNo);
            $sheet->setCellValue("B{$row}", '匯款');
            $sheet->setCellValue("C{$row}", $apply->OAmountWithTax);
            $sheet->setCellValue("E{$row}", $apply->BizPartnerId . "\n" . ($bankInfo->AccountName ?? ''));
            $sheet->setCellValueExplicit("F{$row}", ($bankInfo->BankId ?? '') . "\n" . ($bankInfo->BankName ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", ($bankInfo->BankAccount ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

            $row++;
        }

        // 標題
        $sheet->setCellValue('I3', $today);
        $sheet->setCellValue('B3', $user_name);
        $sheet->setCellValue('F3', $deptName);

        $sumRow = ($row > 10) ? $row - 1 : 10;
        $totalRow = $sumRow + 1;
        $sheet->setCellValue("C{$totalRow}", "=SUM(C5:C{$sumRow})");

        $writer = new Xlsx($spreadsheet);
        $writer->save($savePath);
    }

    // 產生單筆報銷黏存單 Excel
    private function buildSlipExcel(string $BillNo, string $savePath): void
    {
        $templatePath = resource_path('templates/reimburse.xlsx');
        if (!file_exists($templatePath)) {
            throw new \RuntimeException('reimburse.xlsx 範本不存在');
        }

        $dbWMS = DB::connection('wms_old');
        $dbT8  = DB::connection('t8_online');

        $master = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
        if (!$master) {
            throw new \RuntimeException("單據 {$BillNo} 不存在");
        }

        $details = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->get();

        $totalVoucher = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->sum('VoucherCount') ?? 0;

        $dept = $dbT8->table('comDepartment')
            ->where('DeptId', $master->DeptId)
            ->where('DeptId', '!=', '0001')
            ->first();
        $deptName = $dept->DeptName ?? '';

        $FeeNotes = '';
        $i = 1;
        foreach ($details as $d) {
            $FeeNotes .= "\n{$i}.  ";
            if (!empty($d->ProjectId)) {
                $project = $dbT8->table('comProject')
                    ->where('ProjectId', $d->ProjectId)
                    ->first();
                $projectName = $project->ProjectName ?? '';
                $FeeNotes .= "合約號:{$projectName}{$d->ProjectId}\n   ";
            }
            if (!empty($d->CU_MaterialId)) {
                $FeeNotes .= "作番號:{$d->CU_MaterialId}\n    ";
            }
            $FeeNotes .= "費用說明:{$d->Remark}\n    ";
            $i++;
        }

        $reader = IOFactory::createReader('Xlsx');
        $spreadsheet = $reader->load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('H3', $BillNo);
        $sheet->setCellValue('H5', $master->BillDate);
        $sheet->setCellValue('H6', $deptName);
        $sheet->setCellValue('G2', '列印日期：' . date('Y-m-d'));
        $sheet->setCellValue('H8', '■ 廠商   □ 員工');
        $sheet->setCellValue('H9', "□ 現金\n■ 銀行轉帳\n□ 沖帳及金額\n（       ）\n預付款申請單號\nNO.");
        $sheet->setCellValue('H10', $master->OAmountWithTax);
        $sheet->setCellValue('H11', $totalVoucher);
        $sheet->setCellValue('G13', $FeeNotes);

        $writer = new Xlsx($spreadsheet);
        $writer->save($savePath);
    }

    public function batchZip(Request $request)
    {
        $billNos = $request->input('ids', []);
        if (empty($billNos)) {
            return response()->json(['message' => 'no ids'], 422);
        }

        $workDir = storage_path('app/tmp_batch_' . uniqid());
        if (!is_dir($workDir) && !mkdir($workDir, 0775, true)) {
            return response()->json(['message' => 'mkdir fail'], 500);
        }

        // 1. 請款明細 Excel
        $detailExcelPath = $workDir . '/請款明細表.xlsx';
        try {
            $this->buildDetailExcel($billNos, $detailExcelPath);
        } catch (\Throwable $e) {
            \Log::error('明細匯出失敗: ' . $e->getMessage());
        }

        // 2. 各單報銷黏存單
        $slipPaths = [];
        foreach ($billNos as $billNo) {
            $target = $workDir . "/報銷黏存單_{$billNo}.xlsx";
            try {
                $this->buildSlipExcel($billNo, $target);
                if (file_exists($target)) {
                    $slipPaths[] = $target;
                }
            } catch (\Throwable $e) {
                \Log::warning("Slip export failed {$billNo}: " . $e->getMessage());
            }
        }

        // 3. 建立 Zip
        $zipFile = $workDir . '/打包下載_' . date('Ymd_His') . '.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zipFile, \ZipArchive::CREATE) !== true) {
            return response()->json(['message' => 'zip open fail'], 500);
        }
        if (file_exists($detailExcelPath)) {
            $zip->addFile($detailExcelPath, '請款明細表.xlsx');
        }
        foreach ($slipPaths as $p) {
            $zip->addFile($p, basename($p));
        }
        $zip->close();

        // 4. 回傳並刪除
        return response()->download($zipFile)->deleteFileAfterSend(true);
    }
    //新增
    public function create(Request $request)
    {
        $allUsers = User::getActiveUsersWithDepartment();
        $usersByDept = collect($allUsers)->groupBy('dept_id')->toArray(); // 按部門分組
        $isOutsourceContract = $request->boolean('outsource');

        if(!$isOutsourceContract){
            return view('pages.finance.reimbursement_vendor.edit', [
                'isEdit' => false,
                'BillNo' => $this->generateBillNo(),
                'Departments' => T8Department::getActiveDepartmentsWithActivePersons(),
                'myDeptId' => auth()->user()->person->dept_id,
                'UsersByDept' => $usersByDept,
                //'myAccountId' => auth()->user()->account_id,
                //'Users' => User::getActiveUsersWithDepartment(),
            ]);
        }else{
            $outsourceId = $request->input('id');
            //新版
            if(is_numeric($outsourceId)) {
                $outsourceData = OutsourcingContract::with('creator','dept')->find($outsourceId);
                $outsourceData->creator_name = $outsourceData->creator?->name;
                $outsourceData->dept_name = $outsourceData->dept?->dept_name;
            //舊版
            }else{
                $dbBPM = DB::connection('bpm');
                $bpmData = $dbBPM->table('ekp_construct_outsource_main as a')
                    ->select(
                        'a.fd_id',
                        'a.fd_contract_no',
                        'a.fd_construction_name',
                        'a.fd_construction_total_fee',
                        'a.fd_chengShangGongSiMing',
                        'a.fd_3cee3930e79366_text',
                        'd.fd_name as dept_name',
                        'e.fd_name as creator_name',
                    )
                    ->leftJoin('sys_org_element as d', 'd.fd_id', '=', 'a.fd_department')
                    ->leftJoin('sys_org_element as e', 'e.fd_id', '=', 'a.fd_applicant')
                    ->where('a.fd_id', $outsourceId)
                    ->first();
                $outsourceData = (object)[
                    'id' => $bpmData->fd_id,
                    'outsourcing_contract_no' => $bpmData->fd_contract_no,
                    'contract_type_name' => '',
                    'custom' => $bpmData->fd_construction_name,
                    'dept_name' => $bpmData->dept_name,
                    'creator_name' => $bpmData->creator_name,
                    'total_with_tax' => $bpmData->fd_construction_total_fee,
                    'BizPartnerId' => $bpmData->fd_chengShangGongSiMing,
                    'BizPartnerName' => $bpmData->fd_3cee3930e79366_text,
                ];
            }

            return view('pages.finance.reimbursement_vendor.createOutsource', [
                'id' => $outsourceId,
                'isEdit' => false,
                'BillNo' => $this->generateBillNo(),
                'Departments' => T8Department::getActiveDepartmentsWithActivePersons(),
                'myDeptId' => auth()->user()->person->dept_id,
                'UsersByDept' => $usersByDept,
                'outsourceData' => $outsourceData,
            ]);
        }
    }

    //編輯
    public function edit($BillNo)
    {
        $dbWMS = DB::connection('wms_old');
        $data = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
        $detailCount = $dbWMS->table('purchase_apply_detail')->where('BillNo', $BillNo)->count();
        $Users = User::getActiveUsersWithDepartment(); // 只抓在職
        // 檢查主檔人員是否在 Users，不在就補進去
        if ($data && $data->PersonId) {
            $exists = collect($Users)->contains(function ($user) use ($data) {
                return $user['account_id'] == $data->PersonId;
            });
            if (!$exists) {
                $person = User::where('account_id', $data->PersonId)->first();
                if ($person) {
                    $Users[] = [
                        'account_id' => $person->account_id,
                        'name' => $person->name,
                        'dept_id' => $person->dept_id,
                    ];
                }
            }
        }
        return view('pages.finance.reimbursement_vendor.edit', [
            'isEdit' => true,
            'data' => $data,
            'detailCount' => $detailCount,
            'Departments' => T8Department::getActiveDepartmentsWithActivePersons(),
            'Users' => $Users,
            'isAccounting' => Auth::user()->isAccounting(),         //是否為會計人員
            'isSuperAdmin' => Auth::user()->hasRole('超級管理員'),  // 是否為超級管理員
            'isAssistantManager' => Auth::user()->hasRole('工事助理-組長'), // 是否為工事部-助理組長
            'isSelfCreator' => (Auth::user()->account_id == $data->CreatorId), // 是否為創建人
        ]);
    }

    //建立
    public function store(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $data = $request->all();

        // 判斷是否為外包承攬合約
        $isOutsourceContract = isset($data['isOutsourceContract']) && $data['isOutsourceContract'];
        if($isOutsourceContract){
            $BillNo = $this->generateBillNo();
        }else{
            $BillNo = $data['BillNo'];
        }

        $dbWMS->beginTransaction();
        DB::beginTransaction();
        try {
            //ddd($data);
            $TaxRate = isset($data['TaxId']) ?  (($data['TaxId'] == "ST101" || $data['TaxId'] == "ST102") ? 0 : 0.05) : null;
            //新增主檔
            $dbWMS->table('purchase_apply')->insert([
                'BillNo' => $BillNo, //單據編號
                'BillDate' => $data['BillDate'], //單據日期
                'BizPartnerId' => $data['BizPartnerId'], //供應商ID
                'DeptId' => $data['DeptId'], //報銷單位
                'PersonId' => $data['PersonId'], //報銷人
                'CurrId' => $data['CurrId'], //幣別
                'IsPriceWithTax' => $data['IsPriceWithTax'], //單價含稅
                'TaxId' => $data['TaxId'], //稅碼
                'TaxRate' => $TaxRate, //稅率
                'CurrentState' => '0', //流程狀態(草稿)
                'CreatorId' => auth()->user()->account_id, //創建人
                'CurrOAmount' => self::getCurrencyRate($data['CurrId']), //匯率
                'is_outsource' => 0, //是否為外包承攬合約
            ]);
            $this->logService->logAction(
                type: 'vendor',
                key: $BillNo,
                action: '新增',
                prevState: 0,
                newState: 0
            );

            // 判斷是否為外包承攬合約
            if($isOutsourceContract){
                $outsourceId = $data['id'];
                //新版
                if(is_numeric($outsourceId)) {
                    $outsourceData = OutsourcingContract::find($outsourceId);
                    $contract_no = $outsourceData->outsourcing_contract_no;
                //舊版
                }else{
                    $outsourceData = EkpConstructOutsourceMain::find($outsourceId);
                    $contract_no = $outsourceData->fd_contract_no;
                    //ddd($outsourceData);
                }
                $map = [
                    'first' => 1,
                    'second'=> 2,
                    'third' => 3,
                ];
                $RowCode = 1;
                $dbWMS->table('purchase_apply')
                    ->where('BillNo', $BillNo)
                    ->update(['is_outsource' => 1]);
                //新增明細
                foreach ($data['detail'] as $detail_id=>$facility) {
                    foreach ($facility as $key=>$item) {
                        $number = $map[$key];
                        $remark = $data['type'][$detail_id].'第'.$number.'次'.$data[$key][$detail_id].'%';
                        //ddd($remark);
                        $dbWMS->table('purchase_apply_detail')->insert([
                            'BillNo'         => $BillNo, //單據編號
                            'RowCode'        => $RowCode, //明細行號
                            'ItemType'       => 1, //項目類別
                            'FeeTypeGen'     => 30, //費用類別大項(安裝調試)
                            'MaterialId'     => 'M1-0001', //費用項目ID(安裝調試)
                            'SUnitId'        => 'LS', //單位
                            'SPrice'         => $item, //單價
                            'SQuantity'      => 1, //數量
                            'OAmount'        => $item - ($item * 0.05),//報銷金額 (原幣值未稅)
                            'OTax'           => $item*0.05,//報銷稅額 (原幣值)
                            'OAmountWithTax' => $item,//報銷金額 (原幣值含稅)
                            'LAmountWithTax' => $item,//報銷金額 (本幣值含稅)
                            'VoucherType'    => 0, //憑證類型
                            'VoucherCount'   => 1, //憑證張數
                            'InvoiceId'      => 21, //發票ID
                            'InvoiceDate'    => null, //發票日期(先不填)
                            'InvoiceNo'      => null, //發票號碼(先不填)
                            'OtherVoucher'   => null, //其他憑證
                            'TaxId'          => 'ST005', //稅碼
                            'TaxRate'        => 0.5, //稅率
                            'ProjectId'      => $contract_no, //合約號
                            'CU_MaterialId'  => $data['facility_no'][$detail_id] ?? '', //作番號
                            'Remark'         => $remark,//費用說明
                            'CreatorId'      => auth()->user()->account_id, //創建人
                        ]);
                        if(is_numeric($outsourceId)) {
                            OutsourcingContractDetailReimbursement::create([
                                'outsourcing_contract_detail_id' => $detail_id,
                                'number' => $number,
                                'BillNo' => $BillNo,
                                'amount' => $item,
                            ]);
                        }else{
                            PurchaseApplyConstructOutsourceDetail::create([
                                'id' => $detail_id.'_'.$number,
                                'BillNo' => $BillNo,
                                'RowCode' => $RowCode,
                                'fd_id' => $detail_id,
                                'fd_parent_id' => $outsourceData->fd_id,
                                'status' => 1,
                                'Creator' => auth()->user()->account_id,
                            ]);
                        }
                        $RowCode++;
                    }
                }
                $this->recalculateAmounts($BillNo);
            }
            $dbWMS->commit();
            DB::commit();
            return response()->json(['success' => true, 'BillNo' => $BillNo]);
        } catch (\Throwable $e) {
            $dbWMS->rollBack();
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '新增失敗: ' . $e->getMessage()
            ], 500);
        }
    }

    //更新
    public function update(Request $request, $BillNo)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
        $original = (array) $main;
        $data = $request->all();
        $isAccounting = Auth::user()->isAccounting();       //是否為會計人員
        $isSuperAdmin = Auth::user()->hasRole('超級管理員'); // 是否為超級管理員
        $isAssistantManager = Auth::user()->hasRole('工事助理-組長'); // 是否為工事部-助理組長
        $user_id = auth()->user()->account_id;
        $now = date('Y-m-d H:i:s');
        $updated = [];
        // 檢測幣別變更
        $currencyChanged = isset($data['CurrId']) && $data['CurrId'] != $main->CurrId;
        //ddd($data);
        // 狀態變更
        if ($data['action'] == '改回審核中' && in_array($main->CurrentState, ['2', '3'])) { //通過、作廢狀態且會計才能改回審核中
            // 權限檢查
            if (!$isSuperAdmin && !$isAccounting) {
                return response()->json(['success' => false, 'message' => '無權限變更狀態']);
            }
            $updated = [
                'CurrentState' => 1, // 審核中
                'LastOperateTime' => $now,
                'LastOperatorId' => $user_id,
            ];
            $this->logService->logAction(
                type: 'vendor',
                key: $BillNo,
                action: '改回審核中',
                prevState: $main->CurrentState,
                newState: 1
            );
            $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->update($updated);
            return response()->json(['success' => true, 'message' => '狀態已更新']);
        } elseif ($data['action'] == '存檔' && in_array($main->CurrentState, ['0', '5'])) { //草稿或退回狀態才能存檔
            // 草稿或退回狀態才能存檔
            $updated = [
                'DeptId' => $data['DeptId'],
                'PersonId' => $data['PersonId'],
                'BizPartnerId' => $data['BizPartnerId'],
                'CurrId' => $data['CurrId'],
                'IsPriceWithTax' => $data['IsPriceWithTax'],
                'TaxId' => $data['TaxId'],
                'TaxRate' => ($data['TaxId'] == "ST101" || $data['TaxId'] == "ST102") ? 0 : 0.05,
            ];

            // 幣別變更時更新匯率並重算明細
            if ($currencyChanged) {
                $newCurrOAmount = self::getCurrencyRate($data['CurrId'], $main->BillDate);
                $updated['CurrOAmount'] = $newCurrOAmount;

                DB::beginTransaction();
                try {
                    // 更新主檔
                    $dbWMS->table('purchase_apply')
                        ->where('BillNo', $BillNo)
                        ->update($updated);

                    // 更新明細本幣值
                    $this->updateDetailsCurrency($BillNo, $newCurrOAmount);

                    // 重新計算表頭總計
                    $amounts = $this->recalculateAmounts($BillNo);
                    // 記錄日誌
                    $updated['OAmountWithTax'] = $amounts->sumWithTax;
                    $updated['OAmount'] = $amounts->sumAmount;
                    $updated['OTax'] = $amounts->sumOTax;
                    $updated['LAmountWithTax'] = $amounts->sumLAmountWithTax;
                    $this->logMainUpdate($BillNo, $original, $updated);

                    DB::commit();

                    return response()->json([
                        'success' => true,
                        'message' => '存檔成功(已更新匯率及明細金額)',
                        'CurrOAmount' => $newCurrOAmount,
                        'OAmountWithTax' => $amounts->sumWithTax,
                        'OAmount' => $amounts->sumAmount,
                        'OTax' => $amounts->sumOTax,
                        'LAmountWithTax' => $amounts->sumLAmountWithTax,
                    ]);
                } catch (\Throwable $e) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => '存檔失敗: ' . $e->getMessage()], 500);
                }
            }

            // 一般存檔(無幣別變更)
            $dbWMS->table('purchase_apply')
                ->where('BillNo', $BillNo)
                ->update($updated);

            $this->logMainUpdate($BillNo, $original, $updated);

            return response()->json(['success' => true, 'message' => '存檔成功']);
        } elseif ($data['action'] == '送審' && in_array($main->CurrentState, ['0', '5'])) { //草稿或退回狀態才能送審
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '送審',
                    prevState: $main->CurrentState,
                    newState: 1
                );
                $updated = [
                    'CurrentState' => 1, // 審核中
                    'construction_submit_time' => null,
                    'construction_withdraw_time' => null,
                    'submitted_at' => $now,
                    'submitted_by' => $user_id,
                    'CurrOAmount' => self::getCurrencyRate($data['CurrId'] ?? 'TWD'), //匯率
                    'LastOperateTime' => $now,
                    'LastOperatorId' => $user_id,
                ];
                // 更新主檔狀態
                $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->update($updated);
                DB::commit();
                return response()->json(['success' => true, 'message' => '送審成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '送審失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '核准' && in_array($main->CurrentState, ['1']) && ($isAccounting || $isSuperAdmin)) { //會計或超級管理員才能核准
            $dbWMS->beginTransaction();
            try {
                $now     = date('Y-m-d H:i:s');
                $user_id = auth()->user()->account_id;

                // 重新鎖定主檔避免並發
                $master = $dbWMS->table('purchase_apply')
                    ->lockForUpdate()
                    ->where('BillNo', $BillNo)
                    ->first();

                if (!$master) {
                    $dbWMS->rollBack();
                    return response()->json(['success' => false, 'message' => '主檔不存在']);
                }
                if ($master->CurrentState != '1') {
                    $dbWMS->rollBack();
                    return response()->json(['success' => false, 'message' => '狀態已變更，無法核准']);
                }

                // 拋入 T8
                $t8Resp = T8::pushCheckBill($BillNo);

                $status   = strtoupper($t8Resp['Status'] ?? ($t8Resp['message']['Status'] ?? ''));
                $errorMsg = $t8Resp['ErrorMsg'] ?? ($t8Resp['message']['ErrorMsg'] ?? '');

                if ($status !== 'SUCCESS') {
                    $errorMsg = preg_replace("/\r\n|\r|\n/", '', $errorMsg);
                    $errorMsg = str_replace(["''", "'"], '', $errorMsg);
                    $dbWMS->rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => ($errorMsg ?: 'T8推送失敗'),
                    ]);
                }
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '核准',
                    prevState: $main->CurrentState,
                    newState: 2
                );
                $updated = [
                    'CurrentState'   => 2,
                    'PermitTime'     => $now,
                    'PermitterId'    => $user_id,
                    'LastOperatorId' => $user_id,
                    'LastOperateTime' => $now,
                ];
                // 推送成功才更新通過狀態
                $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->update($updated);
                $dbWMS->commit();
                return response()->json(['success' => true, 'message' => '核准成功',]);
            } catch (\Throwable $e) {
                $dbWMS->rollBack();
                return response()->json(['success' => false, 'message' => '核准失敗:' . $e->getMessage(),]);
            }
        } elseif ($data['action'] == '退回' && in_array($main->CurrentState, ['1']) && ($isAccounting || $isSuperAdmin)) { //會計或超級管理員才能退回
            $reason = $data['Note'] ?? null; // 退回原因
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '退回',
                    prevState: $main->CurrentState,
                    newState: 5,
                    note: $reason,
                );
                $updated = [
                    'CurrentState' => 5, // 退回
                    'rejected_at' => $now,
                    'rejected_by' => $user_id,
                    'Note' => $reason,
                    'LastOperateTime' => $now,
                    'LastOperatorId' => $user_id,
                ];
                // 更新主檔狀態
                $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->update($updated);
                DB::commit();
                return response()->json(['success' => true, 'message' => '退回成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '退回失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '工事提交' && in_array($main->CurrentState, ['1']) && $isAssistantManager) { //工事助理-組長才能提交
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '工事提交',
                    prevState: $main->CurrentState,
                    newState: 1,
                );
                $dbWMS->table('purchase_apply')
                    ->where('BillNo', $BillNo)
                    ->update([
                        'construction_submit_time' => $now,
                        'LastOperatorId' => $user_id,
                        'LastOperateTime' => $now,
                    ]);
                DB::commit();
                return response()->json(['success' => true, 'message' => '工事提交成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '工事提交失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '工事退回' && in_array($main->CurrentState, ['1']) && $isAssistantManager) { //工事助理-組長才能退回
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '工事退回',
                    prevState: $main->CurrentState,
                    newState: 0,
                    note: $data['Note'] ?? null,
                );
                $dbWMS->table('purchase_apply')
                    ->where('BillNo', $BillNo)
                    ->update([
                        'CurrentState' => 0,
                        'rejected_at' => $now,
                        'rejected_by' => $user_id,
                        'Note' => $data['Note'],
                        'LastOperatorId' => $user_id,
                        'LastOperateTime' => $now,
                        'construction_withdraw_time' => $now,
                        'construction_submit_time' => null,
                    ]);
                DB::commit();
                return response()->json(['success' => true, 'message' => '工事退回成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '工事退回失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '作廢' && in_array($main->CurrentState, ['0', '5'])) { //草稿或退回狀態才能作廢
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '作廢',
                    prevState: $main->CurrentState,
                    newState: 3
                );
                // 作廢主檔
                $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->update(['CurrentState' => 3]); //作廢
                // 更新安裝發包明細狀態
                $dbWMS->table('purchase_apply_construct_outsource_detail')->where('BillNo', $BillNo)->update(['status' => 0]);
                DB::commit();
                return response()->json(['success' => true, 'message' => '單據及相關明細作廢成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '作廢失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '刪除' && $isSuperAdmin) { //硬刪除
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '刪除',
                    prevState: $main->CurrentState,
                    newState: $main->CurrentState
                );
                // 刪除明細
                $dbWMS->table('purchase_apply_detail')->where('BillNo', $BillNo)->delete();
                // 刪除主檔
                $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->delete();
                // 更新安裝發包明細狀態
                $dbWMS->table('purchase_apply_construct_outsource_detail')->where('BillNo', $BillNo)->update(['status' => 0]);
                DB::commit();
                return response()->json(['success' => true, 'message' => '單據及相關明細刪除成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '刪除失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '撤回' && in_array($main->CurrentState, ['1'])) { //審核中才能撤回
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'vendor',
                    key: $BillNo,
                    action: '撤回',
                    prevState: $main->CurrentState,
                    newState: 0
                );
                // 更新主檔狀態
                $dbWMS->table('purchase_apply')
                    ->where('BillNo', $BillNo)
                    ->update([
                        'CurrentState' => 0, //變回草稿
                        'LastOperatorId' => $user_id,
                        'LastOperateTime' => $now,
                    ]);
                DB::commit();
                return response()->json(['success' => true, 'message' => '撤回成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '撤回失敗: ' . $e->getMessage()]);
            }
        }
    }

    //產生預設單據編號
    private function generateBillNo()
    {
        $dbWMS = DB::connection('wms_old');
        $user_id = auth()->user()->account_id;
        $thisMonth = date('ym');
        $tmp = "O" . $user_id . $thisMonth;
        $maxBillNo = $dbWMS->table('purchase_apply')
            ->selectRaw('MAX(CAST(SUBSTRING(BillNo, 11) AS UNSIGNED)) as MaxBillNo')
            ->where('BillNo', 'LIKE', $tmp . '%')
            ->value('MaxBillNo');
        $billNo = ($maxBillNo !== null) ? ($maxBillNo + 1) : 1;
        $billNo = ($billNo < 10) ? "O" . $user_id . $thisMonth . "0" . $billNo : "O" . $user_id . $thisMonth . $billNo;
        return $billNo;
    }

    //檢查供應商統一編號是否存在
    public function check()
    {
        $dbWMS = DB::connection('wms_old');
        $BillNo = request()->input('BillNo');
        $exists = $dbWMS->table('purchase_apply')
            ->where('BillNo', $BillNo)
            ->exists();
        return response()->json(['exists' => $exists]);
    }

    //明細
    public function detail(Request $request, $BillNo)
    {
        $dbT8 = DB::connection('t8_online');
        $dbWMS = DB::connection('wms_old');
        $excel = $request->input('excel', 0);
        // 先取得費用類型對照表
        $feeTypes = $dbT8->table('ComFeeType')
            ->select('FeeTypeId', 'FeeTypeName')
            ->pluck('FeeTypeName', 'FeeTypeId')
            ->toArray();
        //產品代碼
        $productCodes = $dbT8->table('comMaterialGroup')
            ->select('MaterialId', 'MaterialName')
            ->where('MaterialCategoryId', '=', 'Z')
            ->pluck('MaterialName', 'MaterialId')
            ->toArray();
        $main = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
        $data = $dbWMS->table('purchase_apply_detail as a')
            ->select(
                //'a.*',
                'a.BillNo',
                'a.RowCode',
                DB::raw("CASE a.ItemType
                        WHEN '1' THEN '收入費用項目'
                        WHEN '3' THEN '資產'
                    END as ItemType"), //費用類型
                'a.FeeTypeGen', //費用類別
                'a.MaterialId',
                'a.Remark', //費用說明
                'a.SPrice', //單價
                'a.SQuantity', //數量
                'a.OAmount', //未稅金額
                'a.OAmountWithTax', //含稅金額
                DB::raw("CASE a.VoucherType
                        WHEN '0' THEN '發票'
                        WHEN '1' THEN '收據'
                        WHEN '2' THEN '支出證明'
                        WHEN '3' THEN '其他'
                        ELSE '發票'
                    END as VoucherType"), //憑單類型
                'a.VoucherCount', //憑單張數
                'a.InvoiceDate', //發票日期
                'a.InvoiceId', //發票聯式
                'a.InvoiceNo', //發票號碼
                'a.ProjectId', //合約號
                'a.CU_MaterialId', //作番號
            )
            ->where('a.BillNo', $BillNo)
            ->orderBy('a.RowCode', 'desc')
            ->get();
        // 批量查詢客戶名稱
        $projectIds = $data->pluck('ProjectId')->filter()->unique()->toArray();
        $customerMap = getCustomerNamesByProjects($projectIds);
        $FeeTypeGen = Finance::FeeTypeGen();
        $TaxId = Finance::TaxId();
        $InvoiceId = Finance::InvoiceId();
        foreach ($data as $item) {
            if ($item->ItemType == '收入費用項目') {
                $item->MaterialName = $feeTypes[$item->MaterialId] ?? '';
            } elseif ($item->ItemType == '資產') {
                $item->MaterialName = $productCodes[$item->MaterialId] ?? '';
            }
            $item->FeeTypeGen = $FeeTypeGen[$item->FeeTypeGen] ?? '';
            $item->TaxId = $TaxId[$main->TaxId] ?? '';
            $item->InvoiceId = $InvoiceId[$item->InvoiceId] ?? '';
            // 添加客戶名稱
            $item->BizPartnerName = $customerMap[$item->ProjectId] ?? '';
        }

        //輸出exel
        if ($excel == 1) {
            $excelData = $data->map(function ($row) {
                return [
                    '序號'          => $row->RowCode,
                    '費用類型'      => $row->ItemType,
                    '費用類別'      => $row->FeeTypeGen ?? '',
                    '費用項目代碼'  => $row->FeeType ?? '',
                    '費用說明'      => $row->Remark,
                    '單價'          => $row->SPrice,
                    '數量'          => $row->SQuantity,
                    '原幣值含稅'    => $row->OAmountWithTax,
                    '憑單類型'      => $row->VoucherType,
                    '憑單數量'      => $row->VoucherCount,
                    '發票聯式'      => $row->InvoiceId,
                    '發票號碼'      => $row->InvoiceNo,
                    '合約號'        => $row->ProjectId,
                    '作番號'        => $row->CU_MaterialId,
                ];
            });
            $columnWidths = [
                'A' => 5,   //序號
                'B' => 15,  //費用類型
                'C' => 15,  //費用類別
                'D' => 15,  //費用項目代碼
                'E' => 50,  //費用說明
                'F' => 10,  //單價
                'G' => 10,  //數量
                'H' => 10,  //原幣值含稅
                'I' => 10,  //憑單類型
                'J' => 10,  //憑單數量
                'K' => 20,  //發票聯式
                'L' => 15,  //發票號碼
                'M' => 12,  //合約號
                'N' => 12,  //作番號
            ];

            $title = '費用申請單明細';
            // 生成檔案名稱
            $filename = $title . '_' . date('Ymd') . '.xlsx';

            // 返回 Excel 下載
            return Excel::download(new TableExport($excelData, $columnWidths), $filename);
        }
        return response()->json($data);
    }

    //取得選單資料
    private function getDetailFormData()
    {
        $dbT8 = DB::connection('t8_online');
        $dbWMS = DB::connection('wms_old');

        $FeeTypeGen = Finance::FeeTypeGen();
        $FeeTypeMap = Finance::FeeTypeMap(); //自訂的 費用項目代碼
        //費用項目代碼
        $feeTypes = $dbT8->table('ComFeeType')
            ->select('FeeTypeId', 'FeeTypeName')
            ->where('FeeTypeId', 'NOT LIKE', 'A%')
            ->where('FeeTypeId', 'NOT LIKE', 'Z%')
            ->pluck('FeeTypeName', 'FeeTypeId')
            ->toArray();
        // 整理「其他」類別
        $allMapped = [];
        foreach ($FeeTypeMap as $group) {
            $allMapped = array_merge($allMapped, array_keys($group));
        }
        $otherFeeTypes = [];
        foreach ($feeTypes as $id => $name) {
            if (!in_array($id, $allMapped)) {
                $otherFeeTypes[$id] = $name;
            }
        }
        $FeeTypeMapWithOther = $FeeTypeMap;
        $FeeTypeMapWithOther[99] = $otherFeeTypes;
        $FeeTypeMap = $FeeTypeMapWithOther;
        //ddd($feeTypes);

        //產品代碼
        $productCodes = $dbT8->table('comMaterialGroup')
            ->select('MaterialId', 'MaterialName')
            ->where('MaterialCategoryId', '=', 'Z')
            ->pluck('MaterialName', 'MaterialId')
            ->toArray();
        //單位 (式 放最前面)
        $unit = $dbWMS->table('unit')->pluck('UnitName', 'UnitId')->toArray();
        $unitKey = array_search('式', $unit);
        if ($unitKey !== false) {
            $unit = [$unitKey => '式'] + array_diff_key($unit, [$unitKey => '式']);
        }
        $TaxId = Finance::TaxId();
        $InvoiceId = Finance::InvoiceId();
        $VoucherType = Finance::VoucherType();
        return compact('feeTypes', 'productCodes', 'unit', 'FeeTypeGen', 'TaxId', 'InvoiceId', 'VoucherType', 'FeeTypeMap');
    }

    //新增明細view
    public function addDetail($BillNo)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
        $option = $this->getDetailFormData();

        return view('pages.finance.reimbursement_vendor.addDetail', [
            'isEdit' => false,
            'isRead' => false,
            'BillNo' => $BillNo,
            'main' => $main, //主檔資料
            'isAccounting' => Auth::user()->isAccounting(), //是否為會計人員
            'isSuperAdmin' => Auth::user()->hasRole('超級管理員'), // 是否為超級管理員
            'feeTypes' => $option['feeTypes'],
            'FeeTypeMap' => $option['FeeTypeMap'],
            'productCodes' => $option['productCodes'],
            'unit' => $option['unit'],
            'FeeTypeGen' => $option['FeeTypeGen'],
            'TaxId' => $option['TaxId'],
            'InvoiceId' => $option['InvoiceId'],
            'VoucherType' => $option['VoucherType'],
        ]);
    }

    //編輯明細view
    public function editDetail(Request $request, $BillNo, $RowCode)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
        $data = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->where('RowCode', $RowCode)
            ->first();
        $data->facilityNo = $data->CU_MaterialId ?? ''; // 作番號
        if ($data->ItemType == 1) {
            $data->FeeTypeId = $data->MaterialId; // 費用項目代碼
        }
        if ($data->VoucherType === null) {
            $data->VoucherType = 0;
        }
        $option = $this->getDetailFormData();

        $isRead = false;
        if (in_array($main->CurrentState, [1, 2, 3])) {
            $isRead = true;
        }
        return view('pages.finance.reimbursement_vendor.addDetail', [
            'isEdit' => true,
            'isRead' => $isRead,
            'BillNo' => $BillNo,
            'RowCode' => $RowCode,
            'main' => $main, //主檔資料
            'data' => $data, //明細資料
            'isAccounting' => Auth::user()->isAccounting(), //是否為會計人員
            'isSuperAdmin' => Auth::user()->hasRole('超級管理員'), // 是否為超級管理員
            'feeTypes' => $option['feeTypes'],
            'FeeTypeMap' => $option['FeeTypeMap'],
            'productCodes' => $option['productCodes'],
            'unit' => $option['unit'],
            'FeeTypeGen' => $option['FeeTypeGen'],
            'TaxId' => $option['TaxId'],
            'InvoiceId' => $option['InvoiceId'],
            'VoucherType' => $option['VoucherType'],
        ]);
    }
    public function copyDetail($BillNo, $RowCode)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();

        if (!$main) {
            return response()->json(['success' => false, 'message' => '單據不存在']);
        }

        // 取得要複製的明細資料
        $sourceDetail = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->where('RowCode', $RowCode)
            ->first();

        if (!$sourceDetail) {
            return response()->json(['success' => false, 'message' => '明細資料不存在']);
        }

        // 取得最大 RowCode
        $maxRowCode = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->max('RowCode');
        $newRowCode = $maxRowCode ? (int)$maxRowCode + 1 : 1;

        // 將原始資料轉為陣列，方便修改
        $newDetail = (array) $sourceDetail;

        // 更新新明細的 RowCode 和其他欄位
        $newDetail['RowCode'] = $newRowCode;
        $newDetail['CreatorId'] = auth()->user()->account_id;

        // 新增複製的明細
        $dbWMS->table('purchase_apply_detail')->insert($newDetail);

        // 重新計算主檔總額
        $amounts = $this->recalculateAmounts($BillNo);
        return response()->json([
            'success' => true,
            'message' => '明細複製成功',
            'OAmountWithTax' => $amounts->sumWithTax ?? 0,
            'OAmount' => $amounts->sumAmount ?? 0,
            'OTax' => $amounts->sumOTax ?? 0,
            'LAmountWithTax' => $amounts->sumLAmountWithTax ?? 0,
        ]);
    }
    //新建明細
    public function storeDetail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $BillNo = $request->input('BillNo');
        $details = $request->input('details', []);
        //ddd($details);
        // 先查最大 RowCode
        $maxRowCode = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->max('RowCode');
        $RowCode = $maxRowCode ? intval($maxRowCode) : 0;

        //新增
        $insertRows = [];
        foreach ($details as $detail) {
            $RowCode++;
            $ProjectId      = $detail['ProjectId'] ?? null; //合約號
            $CU_MaterialId  = $detail['CU_MaterialId'] ?? null; //作番號
            $ItemType       = $detail['ItemType'] ?? null; //費用類型
            $FeeTypeGen     = $detail['FeeTypeGen'] ?? null; //費用類別
            $FeeTypeId      = $detail['FeeTypeId'] ?? null; //費用項目代碼
            $MaterialId     = $detail['MaterialId'] ?? null; //產品代碼
            $MaterialSpec   = $detail['MaterialSpec'] ?? null; //產品規格
            $UnitId        = $detail['UnitId'] ?? null; //計量單位
            $SPrice         = $detail['SPrice'] ?? null; //單價
            $SQuantity      = $detail['SQuantity'] ?? null; //數量
            $OAmount        = $detail['OAmountUnWithTax'] ?? null; //報銷金額 (原幣值未稅)
            $OTax           = $detail['OTax'] ?? null; //報銷稅額 (原幣值)
            $OAmountWithTax = $detail['OAmountWithTax'] ?? null; //報銷金額 (原幣值含稅)
            $LAmountWithTax = $detail['LAmountWithTax'] ?? null; //報銷金額 (本幣值含稅)
            $VoucherType    = $detail['VoucherType'] ?? null; //憑單類型
            $VoucherCount   = $detail['VoucherCount'] ?? null; //憑單張數
            $OtherVoucher   = $detail['OtherVoucher'] ?? null; //其他憑單說明
            $TaxId          = $detail['TaxId'] ?? 'ST005'; //稅碼
            $TaxRate        = $detail['TaxRate'] ?? 0; //稅率
            $InvoiceDate    = !empty($detail['InvoiceDate']) ? Carbon::make($detail['InvoiceDate'])->format('Y-m-d') : null; //發票日期
            $InvoiceId      = $detail['InvoiceId'] ?? null; //發票聯式
            $InvoiceNo      = $detail['InvoiceNo'] ?? null; //發票號碼
            $Remark         = $detail['Remark'] ?? null; //費用說明

            $insertData = [
                'BillNo'         => $BillNo,
                'RowCode'        => $RowCode,
                'ItemType'       => $ItemType,
                'Remark'         => $Remark,
                'SUnitId'        => $UnitId,
                'SPrice'         => $SPrice,
                'SQuantity'      => $SQuantity,
                'OAmount'        => $OAmount,
                'OTax'           => $OTax,
                'OAmountWithTax' => $OAmountWithTax,
                'LAmountWithTax' => $LAmountWithTax,
                'VoucherType'    => $VoucherType,
                'CreatorId'      => auth()->user()->account_id,
                'VoucherCount'   => $VoucherCount,
                'TaxId'          => $TaxId,
                'TaxRate'        => $TaxRate,
            ];

            if ($ItemType == 1) {
                $insertData['FeeTypeGen'] = $FeeTypeGen;; //費用類別
                $insertData['MaterialId'] = $FeeTypeId; //費用項目代碼
            } elseif ($ItemType == 3) {
                $insertData['MaterialId'] = $MaterialId; //產品代碼
                $insertData['MaterialSpec'] = $MaterialSpec; //產品規格
            }

            if ($VoucherType == 0) {
                //發票
                $insertData['InvoiceDate'] = $InvoiceDate; //發票日期
                $insertData['InvoiceId']   = $InvoiceId; //發票聯式
                $insertData['InvoiceNo']   = $InvoiceNo; //發票號碼
            }

            if ($InvoiceId == 28) {
                $insertData['OtherVoucher'] = $OtherVoucher; //其他憑證
            }

            if (!is_null($ProjectId)) $insertData['ProjectId'] = $ProjectId; //合約號
            if (!is_null($CU_MaterialId)) $insertData['CU_MaterialId'] = $CU_MaterialId; //作番號
            /* if (!is_null($InvoiceId)) $insertData['InvoiceId'] = $InvoiceId;//發票聯式
            if (!is_null($InvoiceNo)) $insertData['InvoiceNo'] = $InvoiceNo;//發票號碼 */

            $insertRows[] = $insertData;
        }

        if (!empty($insertRows)) {
            $dbWMS->table('purchase_apply_detail')->insert($insertRows);
            // 重新計算
            $amounts = $this->recalculateAmounts($BillNo);
        }

        return response()->json([
            'success' => true,
            'BillNo' => $BillNo,
            'OAmountWithTax' => $amounts->sumWithTax ?? 0,
            'OAmount' => $amounts->sumAmount ?? 0,
            'OTax' => $amounts->sumOTax ?? 0,
            'LAmountWithTax' => $amounts->sumLAmountWithTax ?? 0,
        ]);
    }

    public function updateDetail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $BillNo = $request->input('BillNo');
        $details = $request->input('details', []);
        //更新
        foreach ($details as $detail) {
            $RowCode        = $detail['RowCode'] ?? null;
            // 取得原始明細資料
            $original = $dbWMS->table('purchase_apply_detail')->where('BillNo', $BillNo)
                ->where('RowCode', $RowCode)
                ->first();
            $ProjectId      = $detail['ProjectId'] ?? null; //合約號
            $CU_MaterialId  = $detail['CU_MaterialId'] ?? null; //作番號
            $ItemType       = $detail['ItemType'] ?? null; //費用類型
            $FeeTypeGen     = $detail['FeeTypeGen'] ?? null; //費用類別
            $FeeTypeId      = $detail['FeeTypeId'] ?? null; //費用項目代碼
            $MaterialId     = $detail['MaterialId'] ?? null; //產品代碼
            $MaterialSpec   = $detail['MaterialSpec'] ?? null; //產品規格
            $UnitId        = $detail['UnitId'] ?? null; //計量單位
            $SPrice         = $detail['SPrice'] ?? null; //單價
            $SQuantity      = $detail['SQuantity'] ?? null; //數量
            $OAmount        = $detail['OAmountUnWithTax'] ?? null; //報銷金額 (原幣值未稅)
            $OTax           = $detail['OTax'] ?? null; //報銷稅額 (原幣值)
            $OAmountWithTax = $detail['OAmountWithTax'] ?? null; //報銷金額 (原幣值含稅)
            $LAmountWithTax = $detail['LAmountWithTax'] ?? null; //報銷金額 (本幣值含稅)
            $VoucherType    = $detail['VoucherType'] ?? null; //憑單類型
            $VoucherCount   = $detail['VoucherCount'] ?? null; //憑單張數
            $OtherVoucher   = $detail['OtherVoucher'] ?? null; //其他憑單說明
            $TaxId          = $detail['TaxId'] ?? 'ST005'; //稅碼
            $TaxRate        = $detail['TaxRate'] ?? 0; //稅率
            $InvoiceDate    = !empty($detail['InvoiceDate']) ? Carbon::make($detail['InvoiceDate'])->format('Y-m-d') : null; //發票日期
            $InvoiceId      = $detail['InvoiceId'] ?? null; //發票聯式
            $InvoiceNo      = $detail['InvoiceNo'] ?? null; //發票號碼
            $Remark         = $detail['Remark'] ?? null; //費用說明
            $updateData = [
                'ItemType'       => $ItemType,
                'Remark'         => $Remark,
                'SUnitId'        => $UnitId,
                'SPrice'         => $SPrice,
                'SQuantity'      => $SQuantity,
                'OAmount'        => $OAmount,
                'OTax'           => $OTax,
                'OAmountWithTax' => $OAmountWithTax,
                'LAmountWithTax' => $LAmountWithTax,
                'VoucherType'    => $VoucherType,
                'VoucherCount'   => $VoucherCount,
                'TaxId'          => $TaxId,
                'TaxRate'        => $TaxRate,
            ];
            if ($ItemType == 1) {
                $updateData['FeeTypeGen'] = $FeeTypeGen;; //費用類別
                $updateData['MaterialId'] = $FeeTypeId; //費用項目代碼
            } elseif ($ItemType == 3) {
                $updateData['MaterialId'] = $MaterialId; //產品代碼
                $updateData['MaterialSpec'] = $MaterialSpec; //產品規格
            }

            if ($VoucherType == 0) {
                //發票
                $updateData['InvoiceDate'] = $InvoiceDate; //發票日期
                $updateData['InvoiceId'] = $InvoiceId; //發票聯式
                $updateData['InvoiceNo'] = $InvoiceNo; //發票號碼
            }

            if ($InvoiceId == 28) {
                $updateData['OtherVoucher'] = $OtherVoucher; //其他憑證
            }

            if (!is_null($ProjectId)) $updateData['ProjectId'] = $ProjectId; //合約號
            if (!is_null($CU_MaterialId)) $updateData['CU_MaterialId'] = $CU_MaterialId; //作番號
            $this->logDetailUpdate($BillNo, $RowCode, (array)$original, $updateData);
            $dbWMS->table('purchase_apply_detail')
                ->where('BillNo', $BillNo)
                ->where('RowCode', $RowCode)
                ->update($updateData);
        }
        // 重新計算
        $amounts = $this->recalculateAmounts($BillNo);
        return response()->json([
            'success' => true,
            'BillNo' => $BillNo,
            'OAmountWithTax' => $amounts->sumWithTax ?? 0,
            'OAmount' => $amounts->sumAmount ?? 0,
            'OTax' => $amounts->sumOTax ?? 0,
            'LAmountWithTax' => $amounts->sumLAmountWithTax ?? 0,
        ]);
    }

    // 刪除明細
    public function destroyDetail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $BillNo = $request->input('BillNo');
        $RowCode = $request->input('RowCode');

        try {
            DB::beginTransaction();
            // 取要刪除的明細金額
            $detail = $dbWMS->table('purchase_apply_detail')
                ->select('OAmountWithTax', 'OAmount')
                ->where('BillNo', $BillNo)
                ->where('RowCode', $RowCode)
                ->first();
            if (!$detail) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '明細不存在']);
            }
            // 鎖主檔
            $main = $dbWMS->table('purchase_apply')
                ->where('BillNo', $BillNo)
                ->lockForUpdate()
                ->first();
            if (!$main) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '主檔不存在']);
            }

            // 刪除明細
            $deleted = $dbWMS->table('purchase_apply_detail')
                ->where('BillNo', $BillNo)
                ->where('RowCode', $RowCode)
                ->delete();

            if (!$deleted) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '刪除失敗']);
            }

            // 重新計算(內建防呆邏輯)
            $amounts = $this->recalculateAmounts($BillNo);

            // 紀錄日誌
            $dbWMS->table('purchase_apply_log')->insert([
                'BillNo'     => $BillNo,
                'content'    => '',
                'OperatorId' => auth()->user()->account_id,
            ]);

            DB::commit();
            return response()->json([
                'success'        => true,
                'message'        => '明細刪除成功',
                'OAmountWithTax' => $amounts->sumWithTax,
                'OAmount' => $amounts->sumAmount,
                'OTax' => $amounts->sumOTax,
                'LAmountWithTax' => $amounts->sumLAmountWithTax,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => '刪除異常']);
        }
    }

    // 驗證發票是否存在
    public function checkinvoiceNo(Request $request)
    {
        $dbT8 = DB::connection('t8_online');
        $dbWMS = DB::connection('wms_old');
        $invoiceNo = $request->input('invoiceNo');
        $BillNo = $request->input('BillNo');

        // 檢查1：從 apStockInvoice 表檢查
        $existsInApStock = $dbT8->table('apStockInvoice')
            ->where('InvoiceNo', $invoiceNo)
            ->where('InvoiceNo', '!=', '') // 排除空值
            ->when($BillNo, function ($query) use ($BillNo) {
                $query->where('FromBillNo', '!=', $BillNo); // 排除當前單據
            })
            ->exists();

        // 檢查2：從 purchase_apply_detail 表檢查（排除作廢狀態）
        $existsInPurchaseApply = $dbWMS->table('purchase_apply_detail as pad')
            ->leftJoin('purchase_apply as pa', 'pad.BillNo', '=', 'pa.BillNo')
            ->where('pad.InvoiceNo', $invoiceNo)
            ->where('pad.BillNo', '!=', $BillNo) // 排除當前單據
            ->whereNotNull('pad.BillNo')
            ->where('pad.BillNo', '!=', '')
            ->where('pa.CurrentState', '!=', '3') // 排除作廢狀態
            ->exists();

        $exists = $existsInApStock || $existsInPurchaseApply;

        return response()->json([
            'isValid' => !$exists, // 如果不存在則有效
            'exists' => $exists,
            'message' => $exists ? '此發票號碼已被使用' : '發票號碼可以使用'
        ]);
    }
    // 取得操作記錄View
    public function actionLogsDetails($BillNo)
    {
        return response()->json($this->logService->getActionLogs('vendor', $BillNo));
    }
    // 取得操作記錄
    public function actionLogs($BillNo)
    {
        return view('partials.table-detail', [
            'title' => '單據操作記錄',
            'detailId' => $BillNo,
            'detail' => 'actionLogsDetails',
        ]);
    }
    //取得匯率 (用台灣銀行當日提供的csv檔抓取)
    private static function getCurrencyRate($currId, $invoiceDate = null): float|int
    {
        $invoiceDate = $invoiceDate ?? Carbon::today();
        if (strtoupper($currId) === 'RMB') {
            $currId = 'CNY';
        }

        // 臺幣固定為 1
        if ($currId === 'TWD' || !isset($currId)) {
            return 1;
        }

        $date = date('Y-m-d', strtotime($invoiceDate . ' -1 day'));
        while (true) {
            $url = 'https://rate.bot.com.tw/xrt/flcsv/0/' . $date;
            $response = Http::get($url);
            if ($response->ok() && str_contains($response->body(), $currId)) {
                $csv = $response->body();
                $lines = explode("\n", $csv);
                foreach ($lines as $line) {
                    $fields = str_getcsv($line);
                    if (isset($fields[0]) && str_contains($fields[0], $currId)) {
                        $bankSellRate = $fields[12] ?? null; // 本行賣出

                        // 反轉匯率:外幣 → 臺幣
                        $rateTwdBase = 1 / $bankSellRate; // 反過來，以 TWD 為 1
                        return round($rateTwdBase, 6);
                    }
                }
            }

            // 往前找上一個營業日
            $date = date('Y-m-d', strtotime($date . ' -1 day'));
            if (Carbon::parse($date)->lt(Carbon::parse($invoiceDate)->subDays(30))) {
                return 1; // 超過30天找不到匯率則回傳1
            }
        }
    }

    /**
     * 記錄主檔變更
     */
    private function logMainUpdate(
        string $billNo,
        array $original,
        array $updated,
    ): void {
        $this->logService->logMainChanges(
            type: 'vendor',
            key: $billNo,
            original: $original,
            updated: $updated,
            trackedFields: self::TRACKED_MAIN_FIELDS
        );
    }

    /**
     * 記錄明細變更
     */
    private function logDetailUpdate(
        string $billNo,
        int $rowCode,
        array $original,
        array $updated
    ): void {
        $this->logService->logDetailChanges(
            type: 'vendor',
            key: $billNo,
            rowCode: $rowCode,
            original: $original,
            updated: $updated,
            trackedFields: self::TRACKED_DETAIL_FIELDS
        );
    }
    /**
     * 重新計算單據的所有金額總計
     * @param string $BillNo 單據編號
     * @return object 包含各項總計的物件
     */
    private function recalculateAmounts(string $BillNo): object
    {
        $dbWMS = DB::connection('wms_old');

        // 檢查是否還有明細
        $hasDetails = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->exists();

        if (!$hasDetails) {
            // 最後一筆刪除後直接歸零(防呆)
            $amounts = (object)[
                'sumWithTax' => 0,
                'sumAmount' => 0,
                'sumOTax' => 0,
                'sumLAmountWithTax' => 0,
            ];
        } else {
            // 有明細時才計算
            $amounts = $dbWMS->table('purchase_apply_detail')
                ->where('BillNo', $BillNo)
                ->selectRaw('
                COALESCE(SUM(OAmountWithTax), 0) as sumWithTax,
                COALESCE(SUM(OAmount), 0) as sumAmount,
                COALESCE(SUM(OTax), 0) as sumOTax,
                COALESCE(SUM(LAmountWithTax), 0) as sumLAmountWithTax
            ')
                ->first();
        }

        // 更新主檔
        $dbWMS->table('purchase_apply')
            ->where('BillNo', $BillNo)
            ->update([
                'OAmountWithTax' => $amounts->sumWithTax ?? 0,
                'OAmount' => $amounts->sumAmount ?? 0,
                'OTax' => $amounts->sumOTax ?? 0,
                'LAmountWithTax' => $amounts->sumLAmountWithTax ?? 0,
            ]);

        return $amounts;
    }
    /**
     * 更新所有明細的本幣含稅金額(根據新匯率)
     */
    private function updateDetailsCurrency(string $BillNo, float $newCurrOAmount): void
    {
        $dbWMS = DB::connection('wms_old');

        $details = $dbWMS->table('purchase_apply_detail')
            ->where('BillNo', $BillNo)
            ->get(['RowCode', 'OAmountWithTax']); // 只需要原幣含稅金額

        foreach ($details as $detail) {
            $dbWMS->table('purchase_apply_detail')
                ->where('BillNo', $BillNo)
                ->where('RowCode', $detail->RowCode)
                ->update([
                    'LAmountWithTax' => round($detail->OAmountWithTax * $newCurrOAmount, 0), // 本幣含稅 = 原幣含稅 × 新匯率
                ]);
        }
    }
}
