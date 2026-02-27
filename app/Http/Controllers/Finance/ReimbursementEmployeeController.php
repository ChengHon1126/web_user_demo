<?php
/**
 * 費用申請單(員工)
 * rib主檔、rib_sub明細
 * rib主檔的 OAmount 未稅報銷金額、OAmountWithTax 報銷金額
 * rib_sub明細的 OAmountUnWithTax 未稅報銷金額、OAmount 報銷金額
 */

namespace App\Http\Controllers\Finance;

use App\Actions\Common\OldWms;
use App\Actions\Common\T8;
use App\Actions\Common\Table;
use App\Enums\Finance;
use App\Exports\TableExport;
use App\Http\Controllers\Controller;
use App\Models\T8Department;
use App\Models\User;
use App\Services\Finance\ReimbursementLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;


class ReimbursementEmployeeController extends Controller implements HasMiddleware
{
    // 定義要追蹤的欄位
    private const TRACKED_MAIN_FIELDS = [
        'DeptId',
        'WriteOffId',
        'GatheringPersonId',
        'TransactId',
        'CurrId',
        'CurrOAmount',
        'IsContainTax',
        'pay_type',
        'expected_paid_date',
        'BankId',
        'BankName',
        'BankAccount',
        'BankAccountName',
    ];

    private const TRACKED_DETAIL_FIELDS = [
        'ProjectId',
        'CU_MaterialId',
        'FeeDate',
        'TaxNo',
        'FeeTypeGen',
        'FeeTypeId',
        'FeeDeptId',
        'WriteOffId',
        'FeeNoteShow',
        'UnitId',
        'Quantity',
        'Price',
        'TaxId',
        'IsCounteract',
        'VoucherType',
        'VoucherCount',
        'OAmount',
        'LAmount',
        'OAmountUnWithTax',
        'LAmountUnWithTax',
        'OTax',
        'LTax',
        'InvoiceDate',
        'InvoiceId',
        'InvoiceNo',
        'OtherVoucher',
        'TaxRate',
        'CurrOAmount',
    ];
    public function __construct(
        protected ReimbursementLogService $logService
    ) {}
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.11003.view',    only: ['index', 'data']),
            new Middleware('permission:menu.11003.create',  only: ['create', 'store']),
        ];
    }

    public function index()
    {
        return view("partials.table", [
            'title' => '費用申請單(員工)',
            'main' => 'finance',
            'sub' => 'reimbursement_employee',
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
            'toolbars' => 'pages/finance/reimbursement_employee/toolbar',
            'data' => [
                'create' => OldWms::get_link_iframe('rib01-create.php'),
                'edit' => OldWms::get_link_iframe('rib01-check.php') . '&BillNo=',
                'paymentList' => OldWms::get_link_iframe('rib01-paid-index.php'),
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
                User::getAccountIdsByDepartment('宜花營銷處'),
                User::getAccountIdsByDepartment('宜花工務部'),
                User::getAccountIdsByDepartment('嘉南營銷處'),
                User::getAccountIdsByDepartment('嘉南工務部')
            );
            $allMemberAccountIds = array_merge($allMemberAccountIds, $assistantUsers);
        }
        $dataQuery = $dbWMS->table('rib as a')
            ->leftJoin('rib_sub as b', 'b.rib_id', '=', 'a.rib_id')
            ->select(
                'a.rib_id',
                'a.BillNo', //單號
                'a.BillDate', //單據日期
                'a.DeptId', //申請部門ID
                'a.WriteOffId', //報銷人ID
                'a.GatheringPersonId', //收款人ID
                'a.TransactId', //經辦人ID
                'a.CreatorId', //創建人ID
                'a.OAmountWithTax', //含稅金額
                'a.IsContainTax', //是否含稅
                'a.pay_type', //付款方式
                'a.construction_submit_time', //工事提交時間
                DB::raw("CASE WHEN a.expected_paid_date = '0000-00-00 00:00:00' THEN NULL ELSE a.expected_paid_date END as expected_paid_date"), //預計付款日
                DB::raw("CASE WHEN a.paid_date = '0000-00-00 00:00:00' THEN NULL ELSE a.paid_date END as paid_date"), //實際付款日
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
            )
            ->when($type !== 'ALL', function ($query) use ($type) {
                $query->where('a.CurrentState', $type);
            })
            ->when(!$isSuperAdmin && !$isAccounting, function ($query) use ($user, $allMemberAccountIds) {
                // 非會計人員，只能看到自己的單據
                $query->where(function ($q) use ($user, $allMemberAccountIds) {
                    $q->orWhere('a.CreatorId', $user->account_id); //創建人
                    $q->orWhere('a.WriteOffId', $user->account_id); //報銷人
                    $q->orWhere('a.TransactId', $user->account_id); //經辦人
                    $q->orWhere('a.GatheringPersonId', $user->account_id); //收款人
                    $q->orWhereIn('a.CreatorId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.WriteOffId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.TransactId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.GatheringPersonId', $allMemberAccountIds); //下屬
                });
            })
            ->when(!$isSuperAdmin && $isAccounting, function ($query) use ($user, $allMemberAccountIds) {
                // 會計人員，可以看到審核中和退回的單據
                $query->where(function ($q) use ($user, $allMemberAccountIds) {
                    $q->whereNotIn('a.CurrentState', ['0']); // 處理草稿都顯示
                    $q->orWhere('a.CreatorId', $user->account_id); //創建人
                    $q->orWhere('a.WriteOffId', $user->account_id); //報銷人
                    $q->orWhere('a.TransactId', $user->account_id); //經辦人
                    $q->orWhere('a.GatheringPersonId', $user->account_id); //收款人
                    $q->orWhereIn('a.CreatorId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.WriteOffId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.TransactId', $allMemberAccountIds); //下屬
                    $q->orWhereIn('a.GatheringPersonId', $allMemberAccountIds); //下屬
                });
            })
            ->groupBy(
                'a.rib_id',
                'a.BillNo',
                'a.BillDate',
                'a.DeptId',
                'a.WriteOffId',
                'a.GatheringPersonId',
                'a.TransactId',
                'a.CreatorId',
                'a.CurrId',
                'a.IsContainTax',
                'a.pay_type',
                'a.OAmountWithTax',
                'a.expected_paid_date',
                'a.paid_date',
                'a.CurrentState',
                'a.construction_submit_time',
                'a.submitted_at',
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
            $row->ApplicantName = $users[$row->WriteOffId] ?? '';
            $row->TransactName = $users[$row->TransactId] ?? '';
            $row->GatheringName = $users[$row->GatheringPersonId] ?? '';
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

            $rib = $dbWMS->table('rib')
                ->select('BillNo', 'OAmountWithTax', 'GatheringPersonId', 'DeptId', 'BankId', 'BankName', 'BankAccount', 'BankAccountName')
                ->where('BillNo', $BillNo)
                ->first();
            if (!$rib) {
                $row++;
                continue;
            }
            $dept = $dbT8->table('comDepartment')
                ->where('DeptId', $rib->DeptId)
                ->where('DeptId', '!=', '0001')
                ->first();
            $user_name = User::getNameByAccountId($rib->GatheringPersonId);
            $deptName = $dept->DeptName ?? '';

            $sheet->setCellValue("A{$row}", $rib->BillNo);
            $sheet->setCellValue("B{$row}", '匯款');
            $sheet->setCellValue("C{$row}", $rib->OAmountWithTax);
            $sheet->setCellValue("E{$row}", $rib->GatheringPersonId . "\n" . ($user_name ?? ''));
            $sheet->setCellValueExplicit("F{$row}", ($rib->BankId ?? '') . "\n" . ($rib->BankName ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", ($rib->BankAccount ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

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

        $master = $dbWMS->table('rib')->where('BillNo', $BillNo)->first();
        if (!$master) {
            throw new \RuntimeException("單據 {$BillNo} 不存在");
        }

        $details = $dbWMS->table('rib_sub')
            ->where('rib_id', $master->rib_id)
            ->get();

        $totalVoucher = $dbWMS->table('rib_sub')
            ->where('rib_id', $master->rib_id)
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
            $FeeNotes .= "費用說明:{$d->FeeNoteShow}\n    ";
            $i++;
        }

        $reader = IOFactory::createReader('Xlsx');
        $spreadsheet = $reader->load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('H3', $BillNo);
        $sheet->setCellValue('H5', Carbon::createFromFormat('Ymd', (string)$master->BillDate)->format('Y-m-d'));
        $sheet->setCellValue('H6', $deptName);
        $sheet->setCellValue('G2', '列印日期：' . date('Y-m-d'));
        $sheet->setCellValue('H8', '□ 廠商   ■ 員工');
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
    public function create()
    {
        $allUsers = User::getActiveUsersWithDepartment();
        $usersByDept = collect($allUsers)->groupBy('dept_id')->toArray(); // 按部門分組
        $myDeptId = Auth::user()->person->dept_id ?? null;

        $Departments = $this->canPickAllDepartments()
            ? T8Department::getActiveDepartmentsWithActivePersons()
            : T8Department::getActiveDepartmentsWithActivePersonsByRoot((string)$myDeptId);
        return view('pages.finance.reimbursement_employee.edit', [
            'isEdit' => false,
            'BillNo' => $this->generateBillNo(),
            'Departments' => $Departments,
            'myDeptId' => $myDeptId,
            'myAccount' => Auth::user(),
            'UsersByDept' => $usersByDept,
            'users' => User::getActiveUsers(),
        ]);
    }

    //編輯
    public function edit($rib_id)
    {
        $dbWMS = DB::connection('wms_old');
        $data = $dbWMS->table('rib')->where('rib_id', $rib_id)->first();
        $detailCount = $dbWMS->table('rib_sub')->where('rib_id', $rib_id)->count();
        $users = User::getActiveUsersWithDepartment(); // 只抓在職
        // 檢查主檔人員是否在 Users，不在就補進去
        if ($data && $data->WriteOffId) {
            $exists = collect($users)->contains(function ($user) use ($data) {
                return $user['account_id'] == $data->WriteOffId;
            });
            if (!$exists) {
                $person = User::where('account_id', $data->WriteOffId)->first();
                if ($person) {
                    $users[] = [
                        'account_id' => $person->account_id,
                        'name' => $person->name,
                        'dept_id' => $person->dept_id,
                    ];
                }
            }
        }
        $user = Auth::user();
        $isAccounting = $user->isAccounting();
        $usersByDept = collect($users)->groupBy('dept_id')->toArray(); // 按部門分組
        $myDeptId = $user->person->dept_id ?? null;

        $Departments = $this->canPickAllDepartments()
            ? T8Department::getActiveDepartmentsWithActivePersons()
            : T8Department::getActiveDepartmentsWithActivePersonsByRoot((string)$myDeptId);

        return view('pages.finance.reimbursement_employee.edit', [
            'isEdit' => true,
            'data' => $data,
            'detailCount' => $detailCount,
            'Departments' => $Departments,
            'TransactName' => User::getNameByAccountId($data->TransactId),
            'users' => $users,
            'isAccounting' => $isAccounting,         //是否為會計人員
            'UsersByDept' => $usersByDept,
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
        //收款人=報銷人
        $bankInfo = $this->getPersonBankInfo($data['WriteOffId'] ?? null);

        //新增主檔
        $rib_id = $dbWMS->table('rib')->insertGetId([
            'BillNo' => $data['BillNo'], //單據編號
            'BillDate' => (int)str_replace('-', '', $data['BillDate']), //單據日期 yyyy-mm-dd to YYYYMMDD
            'TypeId' => 'CF', //單據日期
            'WriteOffType' => 2, //報銷類型(員工)
            'IsTaxBill' => 1,
            'IsPayment' => 0,
            'FlowState' => 0,
            'VaryState' => 0,
            'PermitState' => 0,
            'DeptId' => $data['DeptId'], //報銷單位
            'WriteOffId' => $data['WriteOffId'], //報銷人
            'TransactId' => $data['TransactId'], //經辦人
            'GatheringPersonId' => $data['WriteOffId'], //收款人=報銷人
            'expected_paid_date' => $data['expected_paid_date'], //預計請款日
            'CurrId' => $data['CurrId'], //幣別
            'CurrOAmount' => $this->getCurrencyRate($data['CurrId']), //匯率
            'IsContainTax' => $data['IsContainTax'], //單價含稅
            'CurrentState' => '0', //流程狀態(草稿)
            'CreatorId' => auth()->user()->account_id, //創建人
            // 收款人銀行資料
            'BankId' => $bankInfo['GatheringBankId'],
            'BankName' => $bankInfo['GatheringBankName'],
            'BankAccount' => $bankInfo['GatheringBankAccount'],
            'BankAccountName' => $bankInfo['GatheringBankAccountName'],
        ]);
        $this->logService->logAction(
            type: 'employee',
            key: $rib_id,
            action: '新增',
            prevState: 0,
            newState: 0
        );
        return response()->json(['success' => true, 'rib_id' => $rib_id]);
    }

    //更新
    public function update(Request $request, $rib_id)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('rib')->where('rib_id', $rib_id)->first();
        // 保存原始資料用於比對
        $original = (array) $main;
        $updated = [];

        $data = $request->all();
        $isAccounting = Auth::user()->isAccounting();       //是否為會計人員
        $isSuperAdmin = Auth::user()->hasRole('超級管理員'); // 是否為超級管理員
        $isAssistantManager = Auth::user()->hasRole('工事助理-組長'); // 是否為工事部-助理組長
        $user_id = auth()->user()->account_id;
        $now = date('Y-m-d H:i:s');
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
                'LastOperation' => '改回審核中',
            ];
            $this->logService->logAction(
                type: 'employee',
                key: $rib_id,
                action: '改回審核中',
                prevState: $main->CurrentState,
                newState: 1
            );
            $dbWMS->table('rib')->where('rib_id', $rib_id)->update($updated);

            return response()->json(['success' => true, 'message' => '狀態已更新']);
        } elseif ($data['action'] == '存檔' && in_array($main->CurrentState, ['0', '5'])) { //草稿或退回狀態才能存檔
            $updated = [
                'DeptId' => $data['DeptId'],
                'WriteOffId' => $data['WriteOffId'],
                'TransactId' => $data['TransactId'],
                'GatheringPersonId' => $data['WriteOffId'],//收款人=報銷人
                'CurrId' => $data['CurrId'],
                'CurrOAmount' => $this->getCurrencyRate($data['CurrId']), //匯率
                'IsContainTax' => $data['IsContainTax'],
                'expected_paid_date' => $data['expected_paid_date'],
                'pay_type' => $data['pay_type'],
            ];
            //收款人=報銷人
            $bankInfo = $this->getPersonBankInfo($data['WriteOffId'] ?? null);
            $updated['BankId'] = $bankInfo['GatheringBankId'];
            $updated['BankName'] = $bankInfo['GatheringBankName'];
            $updated['BankAccount'] = $bankInfo['GatheringBankAccount'];
            $updated['BankAccountName'] = $bankInfo['GatheringBankAccountName'];
            // 如果幣別變更,批次更新所有明細
            $currencyChanged = $original['CurrId'] !== $data['CurrId'];
            if ($currencyChanged) {
                $this->updateDetailCurrency($rib_id, $data['CurrId'], $updated['CurrId']);
            }
            // 無論幣別是否變更,都重新計算金額以確保資料一致性
            $amounts = $this->recalculateAmounts($main->rib_id);
            $dbWMS->table('rib')
                ->where('rib_id', $rib_id)
                ->update($updated);
            $this->logMainUpdate($rib_id, $original, $updated);
            return response()->json([
                'success' => true,
                'BillNo' => $main->BillNo,
                'rib_id' => $rib_id,
                'OAmount' => $amounts->sumOAmount,
                'OAmountUnWithTax' => $amounts->sumOAmountUnWithTax,
                'OTax' => $amounts->sumOTax,
            ]);
        } elseif ($data['action'] == '送審' && in_array($main->CurrentState, ['0', '5'])) { //草稿或退回狀態才能送審
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'employee',
                    key: $rib_id,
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
                    'LastOperateTime' => $now,
                    'LastOperatorId' => $user_id,
                    'LastOperation' => '送會計審核',
                ];
                // 更新主檔狀態
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated);
                DB::commit();
                return response()->json(['success' => true, 'message' => '送審成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '送審失敗: ' . $e->getMessage()]);
            }
        } elseif ($data['action'] == '核准' && in_array($main->CurrentState, ['1']) && ($isAccounting || $isSuperAdmin)) { //會計或超級管理員才能核准
            $dbWMS->beginTransaction();
            try {
                // 重新鎖定主檔避免並發
                $master = $dbWMS->table('rib')
                    ->lockForUpdate()
                    ->where('rib_id', $rib_id)
                    ->first();

                if (!$master) {
                    $dbWMS->rollBack();
                    return response()->json(['success' => false, 'message' => '主檔不存在']);
                }
                if ($master->CurrentState != '1') {
                    $dbWMS->rollBack();
                    return response()->json(['success' => false, 'message' => '狀態已變更，無法核准']);
                }
                // 組裝 T8 API 資料
                $api_data = $this->buildT8ApiData($master->rib_id);
                // 拋入 T8 V1/GLFEEWRITEOFF/PostERPData
                $t8Resp = T8::T8_insert($api_data, '/V1/GLFEEWRITEOFF/PostERPData');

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
                    type: 'employee',
                    key: $rib_id,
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
                    'LastOperation' => '送T8',
                ];
                // 推送成功才更新通過狀態
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated);
                $dbWMS->commit();
                return response()->json(['success' => true, 'message' => '核准成功']);
            } catch (\Throwable $e) {
                $dbWMS->rollBack();
                return response()->json(['success' => false, 'message' => '核准失敗:' . $e->getMessage(),]);
            }
        } elseif ($data['action'] == '退回' && in_array($main->CurrentState, ['1']) && ($isAccounting || $isSuperAdmin)) { //會計或超級管理員才能退回
            DB::beginTransaction();
            try {
                $this->logService->logAction(
                    type: 'employee',
                    key: $rib_id,
                    action: '退回',
                    prevState: $main->CurrentState,
                    newState: 5,
                    note: $data['Note'] ?? null,
                );
                $updated = [
                    'CurrentState' => 5, // 退回
                    'rejected_at' => $now,
                    'rejected_by' => $user_id,
                    'Note' => $data['Note'],
                    'LastOperateTime' => $now,
                    'LastOperatorId' => $user_id,
                    'LastOperation' => '退回給申請人',
                ];
                // 更新主檔狀態
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated);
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
                    type: 'employee',
                    key: $rib_id,
                    action: '工事提交',
                    prevState: $main->CurrentState,
                    newState: 1
                );
                $updated = [
                    'construction_submit_time' => $now,
                    'LastOperatorId' => $user_id,
                    'LastOperation' => '工事提交給會計',
                    'LastOperateTime' => $now,
                ];
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated);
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
                    type: 'employee',
                    key: $rib_id,
                    action: '工事退回',
                    prevState: $main->CurrentState,
                    newState: 0,
                    note: $data['Note'] ?? null,
                );
                $updated = [
                    'CurrentState' => 0,
                    'rejected_at' => $now,
                    'rejected_by' => $user_id,
                    'Note' => $data['Note'],
                    'LastOperatorId' => $user_id,
                    'LastOperateTime' => $now,
                    'LastOperation' => '工事退回給申請人',
                    'construction_withdraw_time' => $now,
                    'construction_submit_time' => null,
                ];
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated);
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
                    type: 'employee',
                    key: $rib_id,
                    action: '作廢',
                    prevState: $main->CurrentState,
                    newState: 3
                );
                $updated = [
                    'CurrentState' => 3,
                    'deleted_at' => $now,
                    'deleted_by' => $user_id,
                    'LastOperateTime' => $now,
                    'LastOperatorId' => $user_id,
                    'LastOperation' => '作廢',
                ];
                // 作廢主檔
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated); //作廢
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
                    type: 'employee',
                    key: $rib_id,
                    action: '刪除',
                    prevState: $main->CurrentState,
                    newState: $main->CurrentState
                );
                // 刪除明細
                $dbWMS->table('rib_sub')->where('rib_id', $rib_id)->delete();
                // 刪除主檔
                $dbWMS->table('rib')->where('rib_id', $rib_id)->delete();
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
                    type: 'employee',
                    key: $rib_id,
                    action: '撤回',
                    prevState: $main->CurrentState,
                    newState: 0
                );
                $updated = [
                    'CurrentState' => 0, //變回草稿
                    'LastOperatorId' => $user_id,
                    'LastOperateTime' => $now,
                    'LastOperation' => '撤回',
                ];
                // 更新主檔狀態
                $dbWMS->table('rib')
                    ->where('rib_id', $rib_id)
                    ->update($updated);
                DB::commit();
                return response()->json(['success' => true, 'message' => '撤回成功']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '撤回失敗: ' . $e->getMessage()]);
            }
        }
    }

    //產生預設單據編號
    private function generateBillNo(): string
    {
        $dbWMS = DB::connection('wms_old');
        $user_id = auth()->user()->account_id;
        $thisMonth = date('ym');
        $tmp = "C" . $user_id . $thisMonth;
        $maxBillNo = $dbWMS->table('rib')
            ->selectRaw('MAX(CAST(SUBSTRING(BillNo, 11) AS UNSIGNED)) as MaxBillNo')
            ->where('BillNo', 'LIKE', $tmp . '%')
            ->value('MaxBillNo');
        $billNo = ($maxBillNo !== null) ? ($maxBillNo + 1) : 1;
        return ($billNo < 10) ? "C" . $user_id . $thisMonth . "0" . $billNo : "C" . $user_id . $thisMonth . $billNo;
    }

    //檢查單據編號是否存在
    public function check()
    {
        $dbWMS = DB::connection('wms_old');
        $BillNo = request()->input('BillNo');
        $exists = $dbWMS->table('rib')
            ->where('BillNo', $BillNo)
            ->exists();
        return response()->json(['exists' => $exists]);
    }

    //取得供應商
    public function getBizPartner($BizPartnerId)
    {
        $dbT8 = DB::connection('t8_online');
        $partner = $dbT8->table('comBusinessPartner')
            ->join('comSupplier', 'comBusinessPartner.BizPartnerId', '=', 'comSupplier.BizPartnerId')
            ->select('comBusinessPartner.BizPartnerId', 'comBusinessPartner.BizPartnerName', 'comBusinessPartner.TaxNo')
            //->where('comBusinessPartner.BizPartnerId', '!=', 'V0001')
            ->where('comBusinessPartner.BizPartnerId', $BizPartnerId)
            ->first();

        if ($partner) {
            return [
                'comSupplierId' => $BizPartnerId,
                'comSupplierName' => $partner->BizPartnerName,
                'TaxNo' => $partner->TaxNo,
            ];
        }
        return [
            'comSupplierId' => 'V0001',
            'comSupplierName' => '雜項請款用',
            'TaxNo' => $BizPartnerId,
        ];
    }

    //明細
    public function detail(Request $request, $rib_id)
    {
        $dbT8 = DB::connection('t8_online');
        $dbWMS = DB::connection('wms_old');
        // 先取得費用類型對照表
        $feeTypes = $dbT8->table('ComFeeType')
            ->select('FeeTypeId', 'FeeTypeName')
            ->pluck('FeeTypeName', 'FeeTypeId')
            ->toArray();
        $data = $dbWMS->table('rib_sub as a')
            ->select(
                'a.RowCode',
                'a.FeeDate', //費用日期
                'a.FeeTypeGen', //費用類別
                'a.FeeTypeId', //費用項目代碼
                'a.FeeNoteShow', //費用說明
                'a.FeeDeptId', //報銷單位
                'a.WriteOffId', //報銷人
                'a.Price', //單價
                'a.TaxId', //稅碼
                DB::raw('ROUND(a.Quantity) as Quantity'), // 數量(取整數)
                'a.OAmountUnWithTax', //未稅金額
                'a.OTax', //稅金
                'a.OAmount', //含稅金額
                'a.TaxNo', //供應商統編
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
                'a.OtherVoucher', //其他憑證號碼
                'a.ProjectId', //合約號
                'a.CU_MaterialId' //作番號
            )
            ->where('a.rib_id', $rib_id)
            ->orderBy('a.RowCode', 'desc')
            ->get();
        // 批量查詢客戶名稱
        $projectIds = $data->pluck('ProjectId')->filter()->unique()->toArray();
        $customerMap = getCustomerNamesByProjects($projectIds);
        $FeeTypeGen = Finance::FeeTypeGen();
        $TaxId = Finance::TaxId();
        $InvoiceId = Finance::InvoiceId();
        $departments = T8Department::pluck('dept_name', 'dept_id')->toArray();
        $users = User::getAllAcountName();
        foreach ($data as $item) {
            $item->MaterialName = $feeTypes[$item->FeeTypeId] ?? '';
            $item->FeeTypeGen = $FeeTypeGen[$item->FeeTypeGen] ?? '';
            $item->TaxId = $TaxId[$item->TaxId] ?? '';
            $item->InvoiceId = $InvoiceId[$item->InvoiceId] ?? '';
            $item->ApplicantName = $users[$item->WriteOffId] ?? '';
            $item->DeptName = $departments[$item->FeeDeptId] ?? '';
            // 添加客戶名稱
            $item->BizPartnerName = $customerMap[$item->ProjectId] ?? '';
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
    public function addDetail($rib_id)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('rib')->where('rib_id', $rib_id)->first();
        $option = $this->getDetailFormData();
        $allUsers = User::getActiveUsersWithDepartment();
        $usersByDept = collect($allUsers)->groupBy('dept_id')->toArray(); // 按部門分組

        return view('pages.finance.reimbursement_employee.addDetail', [
            'isEdit' => false,
            'isRead' => false,
            'BillNo' => $main->BillNo,
            'rib_id' => $rib_id,
            'main' => $main, //主檔資料
            'Departments' => T8Department::getActiveDepartmentsWithActivePersons(),
            'UsersByDept' => $usersByDept,
            'users' => User::getActiveUsers(),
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
    public function editDetail(Request $request, $rib_id, $RowCode)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('rib')->where('rib_id', $rib_id)->first();
        $data = $dbWMS->table('rib_sub')
            ->where('rib_id', $main->rib_id)
            ->where('RowCode', $RowCode)
            ->first();
        $data->facilityNo = $data->CU_MaterialId ?? ''; // 作番號
        if ($data->VoucherType === null) {
            $data->VoucherType = 0;
        }
        $option = $this->getDetailFormData();
        $allUsers = User::getActiveUsersWithDepartment();
        $usersByDept = collect($allUsers)->groupBy('dept_id')->toArray(); // 按部門分組
        $isRead = false;
        if (in_array($main->CurrentState, [1, 2, 3])) {
            $isRead = true;
        }
        return view('pages.finance.reimbursement_employee.addDetail', [
            'isEdit' => true,
            'isRead' => $isRead,
            'BillNo' => $main->BillNo,
            'RowCode' => $RowCode,
            'main' => $main, //主檔資料
            'data' => $data, //明細資料
            'Departments' => T8Department::getActiveDepartmentsWithActivePersons(),
            'UsersByDept' => $usersByDept,
            'users' => User::getActiveUsers(),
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

    public function copyDetail($rib_id, $RowCode)
    {
        $dbWMS = DB::connection('wms_old');
        $main = $dbWMS->table('rib')->where('rib_id', $rib_id)->first();

        if (!$main) {
            return response()->json(['success' => false, 'message' => '單據不存在']);
        }

        // 取得要複製的明細資料
        $sourceDetail = $dbWMS->table('rib_sub')
            ->where('rib_id', $rib_id)
            ->where('RowCode', $RowCode)
            ->first();

        if (!$sourceDetail) {
            return response()->json(['success' => false, 'message' => '明細資料不存在']);
        }

        // 取得最大 RowCode
        $maxRowCode = $dbWMS->table('rib_sub')
            ->where('rib_id', $rib_id)
            ->max('RowCode');
        $newRowCode = $maxRowCode ? (int)$maxRowCode + 1 : 1;

        // 將原始資料轉為陣列並移除主鍵
        $newDetail = (array) $sourceDetail;
        unset($newDetail['ribsub_id']); // 移除自動遞增主鍵

        // 更新新明細的 RowCode 和其他欄位
        $newDetail['RowCode'] = $newRowCode;
        $newDetail['RowNo'] = $newRowCode;
        $newDetail['CreatorId'] = auth()->user()->account_id;

        // 新增複製的明細
        $dbWMS->table('rib_sub')->insert($newDetail);

        // 重新計算匯率和本幣金額
        $this->updateDetailCurrency($rib_id, null, $newRowCode);

        // 重新計算主檔總額
        $amounts = $this->recalculateAmounts($rib_id);

        return response()->json([
            'success' => true,
            'message' => '明細複製成功',
            'OAmountWithTax' => $amounts->sumOAmount,
            'OAmount' => $amounts->sumOAmountUnWithTax,
        ]);
    }

    //新建明細
    public function storeDetail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $rib_id = $request->input('rib_id');
        $CurrId = $request->input('CurrId');
        $details = $request->input('details', []);
        $main = $dbWMS->table('rib')->select('BillNo', 'rib_id', 'CurrId')->where('rib_id', $rib_id)->first();
        if (!$main->rib_id) {
            return response()->json(['success' => false, 'message' => '單據不存在']);
        }
        // 先查最大 RowCode
        $maxRowCode = $dbWMS->table('rib_sub')
            ->where('rib_id', $main->rib_id)
            ->max('RowCode');
        $RowCode = $maxRowCode ? (int)$maxRowCode : 0;
        $newRowCodes = [];
        //新增
        $insertRows = [];
        foreach ($details as $detail) {
            $RowCode++;
            $newRowCodes[] = $RowCode;
            $FeeDate = $detail['FeeDate'] ?? null; //費用日期
            $ProjectId = $detail['ProjectId'] ?? null; //合約號
            $CU_MaterialId = $detail['CU_MaterialId'] ?? null; //作番號
            $FeeTypeGen = $detail['FeeTypeGen'] ?? null; //費用類別
            $FeeTypeId = $detail['FeeTypeId'] ?? null; //費用項目代碼
            $FeeDeptId = $detail['FeeDeptId'] ?? null; //報銷部門
            $WriteOffId = $detail['WriteOffId'] ?? null; //報銷人
            $UnitId = $detail['UnitId'] ?? null; //計量單位
            $Price = $detail['Price'] ?? null; //單價
            $Quantity = $detail['Quantity'] ?? null; //數量
            $OAmountUnWithTax = $detail['OAmountUnWithTax'] ?? null; //報銷金額 (原幣值未稅)
            $OTax = $detail['OTax'] ?? null; //報銷稅額 (原幣值)
            $OAmount = $detail['OAmount'] ?? null; //報銷金額 (原幣值含稅)
            $LAmountUnWithTax = $detail['LAmountUnWithTax'] ?? null; //報銷金額 (本幣值未稅)
            $LTax = $detail['LTax'] ?? null; //報銷稅額 (本幣值)
            $LAmount = $detail['LAmount'] ?? null; //報銷金額 (本幣值含稅)
            $VoucherType = $detail['VoucherType'] ?? null; //憑單類型
            $VoucherCount = $detail['VoucherCount'] ?? null; //憑單張數
            $OtherVoucher = $detail['OtherVoucher'] ?? null; //其他憑單說明
            $TaxNo = $detail['TaxNo'] ?? null; //供應商ID
            $TaxId = $detail['TaxId'] ?? 'ST005'; //稅碼
            $IsCounteract = $detail['IsCounteract'] ?? 1; //是否抵扣
            $TaxRate = $detail['TaxRate'] ?? 0; //稅率
            $InvoiceDate = !empty($detail['InvoiceDate']) ? Carbon::make($detail['InvoiceDate'])->format('Y-m-d') : null; //發票日期
            $CurrentLAmount = $this->getCurrencyRate($main->CurrId, $InvoiceDate); //匯率
            $InvoiceId = $detail['InvoiceId'] ?? null; //發票聯式
            $InvoiceNo = $detail['InvoiceNo'] ?? null; //發票號碼
            $FeeNoteShow = $detail['FeeNoteShow'] ?? null; //費用說明

            $insertData = [
                'rib_id' => $main->rib_id,
                'RowCode' => $RowCode,
                'RowNo' => $RowCode,
                'FeeDate' => (int) Carbon::parse($FeeDate ?? Carbon::today())->format('Ymd'),
                'WriteOffType' => 2, //報銷類型 2:員工報銷
                'BizOrgId' => 1000,
                'FeeOrgId' => 1000,
                'FeeCompanyId' => 1000,
                'SupplyOrgId' => 1000,
                'FeeTypeGen' => $FeeTypeGen,
                'FeeTypeId' => $FeeTypeId,
                'FeeDeptId' => $FeeDeptId,
                'WriteOffId' => $WriteOffId,
                'UnitId' => $UnitId,
                'Price' => $Price,
                'Quantity' => $Quantity,
                'OAmountUnWithTax' => $OAmountUnWithTax,
                'OTax' => $OTax,
                'OAmount' => $OAmount,
                'LAmountUnWithTax' => $LAmountUnWithTax,
                'LTax' => $LTax,
                'LAmount' => $LAmount,
                'VoucherType' => $VoucherType,
                'VoucherCount' => $VoucherCount,
                'OtherVoucher' => $OtherVoucher,
                'TaxNo' => $TaxNo,
                'TaxId' => $TaxId,
                'IsCounteract' => (int)$IsCounteract,
                'TaxRate' => $TaxRate,
                'CurrOAmount' => 1, //原幣匯率固定1
                'CurrentLAmount' => $CurrentLAmount,
                'FeeNoteShow' => $FeeNoteShow,
                'WriteOffAmount' => $OAmount,
                'FeeBalance' => $LAmountUnWithTax,
                'FromSourceTag' => 0,
                'CurrId' => $CurrId,
                'CreatorId' => auth()->user()->account_id,
            ];

            if ($VoucherType == 0) {
                //發票
                $insertData['InvoiceDate'] = $InvoiceDate; //發票日期
                $insertData['InvoiceId']   = $InvoiceId; //發票聯式
                $insertData['InvoiceNo']   = $InvoiceNo; //發票號碼
            }

            if ($InvoiceId == 28) {
                $insertData['OtherVoucher'] = $OtherVoucher; //其他憑證
            }

            if ($TaxNo) {
                $BizPartner = $this->getBizPartner($TaxNo);
                $insertData['comSupplierId'] = $BizPartner['comSupplierId'];
                $insertData['comSupplierName'] = $BizPartner['comSupplierName'];
            }

            if (!is_null($ProjectId)) $insertData['ProjectId'] = $ProjectId; //合約號
            if (!is_null($CU_MaterialId)) $insertData['CU_MaterialId'] = $CU_MaterialId; //作番號
            $insertRows[] = $insertData;
        }

        if (!empty($insertRows)) {
            $dbWMS->table('rib_sub')->insert($insertRows);
            // 新增後重新計算每筆明細的本幣金額
            foreach ($newRowCodes as $rowCode) {
                $this->updateDetailCurrency($main->rib_id, null, $rowCode);
            }
        }
        // 無論是否新增明細,都重新計算金額以確保資料一致性
        $amounts = $this->recalculateAmounts($main->rib_id);
        return response()->json([
            'success' => true,
            'BillNo' => $main->BillNo,
            'rib_id' => $rib_id,
            'OAmount' => $amounts->sumOAmount,
            'OAmountUnWithTax' => $amounts->sumOAmountUnWithTax,
            'OTax' => $amounts->sumOTax,
        ]);
    }

    public function updateDetail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $rib_id = $request->input('rib_id');
        $details = $request->input('details', []);
        $CurrId = $request->input('CurrId'); // 若前端有傳

        $main = $dbWMS->table('rib')->select('BillNo', 'rib_id', 'CurrId')->where('rib_id', $rib_id)->first();
        if (!$main->rib_id) {
            return response()->json(['success' => false, 'message' => '單據不存在']);
        }

        foreach ($details as $detail) {
            $RowCode = $detail['RowCode'] ?? null;
            if (!$RowCode) continue;
            // 保存原始資料用於比對
            $original = $dbWMS->table('rib_sub')
                ->where('rib_id', $rib_id)
                ->where('RowCode', $RowCode)
                ->first();

            $FeeDate = $detail['FeeDate'] ?? null;
            $ProjectId = $detail['ProjectId'] ?? null;
            $CU_MaterialId = $detail['CU_MaterialId'] ?? null;
            $FeeTypeGen = $detail['FeeTypeGen'] ?? null;
            $FeeTypeId = $detail['FeeTypeId'] ?? null;
            $FeeDeptId = $detail['FeeDeptId'] ?? null;
            $WriteOffId = $detail['WriteOffId'] ?? null;
            $UnitId = $detail['UnitId'] ?? null;
            $Price = $detail['Price'] ?? null;
            $Quantity = $detail['Quantity'] ?? null;
            $OAmountUnWithTax = $detail['OAmountUnWithTax'] ?? null;
            $OTax = $detail['OTax'] ?? null;
            $OAmount = $detail['OAmount'] ?? null;
            $LAmountUnWithTax = $detail['LAmountUnWithTax'] ?? null;
            $LTax = $detail['LTax'] ?? null;
            $LAmount = $detail['LAmount'] ?? null;
            $VoucherType = $detail['VoucherType'] ?? null;
            $VoucherCount = $detail['VoucherCount'] ?? null;
            $OtherVoucher = $detail['OtherVoucher'] ?? null;
            $TaxNo = $detail['TaxNo'] ?? null;
            $TaxId = $detail['TaxId'] ?? 'ST005';
            $IsCounteract = (int)($detail['IsCounteract'] ?? 1);
            $TaxRate = $detail['TaxRate'] ?? 0;
            $InvoiceDate = !empty($detail['InvoiceDate']) ? Carbon::make($detail['InvoiceDate'])->format('Y-m-d') : null;
            $CurrentLAmount = $this->getCurrencyRate($main->CurrId, $InvoiceDate); //匯率
            $InvoiceId = $detail['InvoiceId'] ?? null;
            $InvoiceNo = $detail['InvoiceNo'] ?? null;
            $FeeNoteShow = $detail['FeeNoteShow'] ?? null;

            $updateData = [
                'FeeDate' => (int) Carbon::parse($FeeDate ?? Carbon::today())->format('Ymd'),
                'FeeTypeGen' => $FeeTypeGen,
                'FeeTypeId' => $FeeTypeId,
                'FeeDeptId' => $FeeDeptId,
                'WriteOffId' => $WriteOffId,
                'UnitId' => $UnitId,
                'Price' => $Price,
                'Quantity' => $Quantity,
                'OAmountUnWithTax' => $OAmountUnWithTax,
                'OTax' => $OTax,
                'OAmount' => $OAmount,
                'LAmountUnWithTax' => $LAmountUnWithTax,
                'LTax' => $LTax,
                'LAmount' => $LAmount,
                'VoucherType' => $VoucherType,
                'VoucherCount' => $VoucherCount,
                'OtherVoucher' => $OtherVoucher,
                'TaxNo' => $TaxNo,
                'TaxId' => $TaxId,
                'IsCounteract' => $IsCounteract,
                'TaxRate' => $TaxRate,
                'FeeNoteShow' => $FeeNoteShow,
                'CurrentLAmount' => $CurrentLAmount,
                'WriteOffAmount' => $OAmount,
                'FeeBalance' => $LAmountUnWithTax,
                'CurrId' => $CurrId,
            ];

            if ($VoucherType == 0) {
                $updateData['InvoiceDate'] = $InvoiceDate;
                $updateData['InvoiceId']   = $InvoiceId;
                $updateData['InvoiceNo']   = $InvoiceNo;
            }

            if ($InvoiceId == 28) {
                $updateData['OtherVoucher'] = $OtherVoucher;
            }

            if (!is_null($ProjectId)) {
                $updateData['ProjectId'] = $ProjectId;
            }
            if (!is_null($CU_MaterialId)) {
                $updateData['CU_MaterialId'] = $CU_MaterialId;
            }

            if ($TaxNo) {
                $BizPartner = $this->getBizPartner($TaxNo);
                $updateData['comSupplierId'] = $BizPartner['comSupplierId'];
                $updateData['comSupplierName'] = $BizPartner['comSupplierName'];
            }
            $this->logDetailUpdate($rib_id, $RowCode, (array)$original, $updateData);

            $dbWMS->table('rib_sub')
                ->where('rib_id', $main->rib_id)
                ->where('RowCode', $RowCode)
                ->update($updateData);
        }

        // 重算主檔加總
        $amounts = $this->recalculateAmounts($main->rib_id);

        return response()->json([
            'success'            => true,
            'BillNo'             => $main->BillNo,
            'OAmount'            => $amounts->sumOAmount,
            'OAmountUnWithTax'   => $amounts->sumOAmountUnWithTax,
            'OTax'               => $amounts->sumOTax,
        ]);
    }

    //刪除明細
    public function destroyDetail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $rib_id = $request->input('rib_id');
        $RowCode = $request->input('RowCode');

        try {
            DB::beginTransaction();


            // 鎖主檔
            $main = $dbWMS->table('rib')
                ->where('rib_id', $rib_id)
                ->lockForUpdate()
                ->first();

            if (!$main) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '主檔不存在']);
            }
            // 取要刪除的明細金額
            $detail = $dbWMS->table('rib_sub')
                ->select('OAmount', 'OAmountUnWithTax')
                ->where('rib_id', $main->rib_id)
                ->where('RowCode', $RowCode)
                ->first();

            if (!$detail) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '明細不存在']);
            }

            // 刪除明細
            $deleted = $dbWMS->table('rib_sub')
                ->where('rib_id', $main->rib_id)
                ->where('RowCode', $RowCode)
                ->delete();

            if (!$deleted) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => '刪除失敗']);
            }

            // 重算主檔加總
            $amounts = $this->recalculateAmounts($main->rib_id);

            DB::commit();
            return response()->json([
                'success'        => true,
                'message'        => '明細刪除成功',
                'OAmountWithTax' => $amounts->sumOAmount,
                'OAmount' => $amounts->sumOAmountUnWithTax,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => '刪除異常']);
        }
    }

    //驗證發票是否存在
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

        // 檢查2：從 rib_sub 表檢查（排除作廢狀態）
        $existsInPurchaseApply = $dbWMS->table('rib_sub as rs')
            ->leftJoin('rib as r', 'r.rib_id', '=', 'rs.rib_id')
            ->where('rs.InvoiceNo', $invoiceNo)
            ->where('r.BillNo', '!=', $BillNo) // 排除當前單據
            ->whereNotNull('r.BillNo')
            ->where('r.BillNo', '!=', '')
            ->where('r.CurrentState', '!=', '3') // 排除作廢狀態
            ->exists();

        $exists = $existsInApStock || $existsInPurchaseApply;

        return response()->json([
            'isValid' => !$exists, // 如果不存在則有效
            'exists' => $exists,
            'message' => $exists ? '此發票號碼已被使用' : '發票號碼可以使用'
        ]);
    }
    // 取得操作記錄View
    public function actionLogsDetails($rib_id)
    {
        return response()->json($this->logService->getActionLogs('employee', $rib_id));
    }
    // 取得操作記錄
    public function actionLogs($rib_id)
    {
        return view('partials.table-detail', [
            'title' => '單據操作記錄',
            'detailId' => $rib_id,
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
    private function getPersonBankInfo(?string $personId): array
    {
        if (!$personId) {
            return [
                'GatheringBankId' => null,
                'GatheringBankName' => null,
                'GatheringBankAccount' => null,
                'GatheringBankAccountName' => null,
            ];
        }

        $dbT8 = DB::connection('t8_online');
        $row = $dbT8->table('comCompanyPersonAccountSetting')
            ->where('PersonId', $personId)
            ->first();

        if (!$row) {
            return [
                'GatheringBankId' => null,
                'GatheringBankName' => null,
                'GatheringBankAccount' => null,
                'GatheringBankAccountName' => null,
            ];
        }

        return [
            'GatheringBankId' => $row->BankId ?? null,
            'GatheringBankName' => $row->BankName ?? null,
            'GatheringBankAccount' => $row->BankAccount ?? null,
            'GatheringBankAccountName' => $row->AccountName ?? null,
        ];
    }
    private function buildT8ApiData(int $ribId): array
    {
        $dbWMS = DB::connection('wms_old');
        $dbT8  = DB::connection('t8_online');

        $master = $dbWMS->table('rib')->where('rib_id', $ribId)->first();
        if (!$master) {
            throw new \RuntimeException('主檔不存在');
        }

        $BillNo            = (string)$master->BillNo;
        $BillDate          = (int)$master->BillDate; // 範例沿用原生 PHP，直接用 YYYYMMDD 整數
        $CurrId            = (string)$master->CurrId;
        $transactId        = (string)$master->TransactId;
        $writeOffId        = (string)$master->WriteOffId;
        $DeptId            = (string)$master->DeptId;
        $GatheringPersonId = (string)$master->GatheringPersonId;
        $IsTaxBill         = (bool)$master->IsTaxBill;
        $OAmountWithTax    = (float)$master->OAmountWithTax;
        $LAmountWithTax    = (float)$master->LAmountWithTax;
        $IsContainTax      = (bool)$master->IsContainTax;

        $details = $dbWMS->table('rib_sub')->where('rib_id', $ribId)->orderBy('RowCode')->get();

        $detailRows = [];
        $rowCode = 0;

        foreach ($details as $row) {
            $rowCode++;

            $FeeDate         = (int)$row->FeeDate; // 假設為 YYYYMMDD 整數
            $FeeTypeId       = (string)$row->FeeTypeId;
            $detailCurrId    = (string)$row->CurrId;
            $detailWriteOff  = (string)($row->WriteOffId ?? $writeOffId);
            $Quantity        = (float)$row->Quantity;
            $Price           = (float)$row->Price;
            $CurrOAmount     = (float)$row->CurrOAmount;
            $CurrentLAmount  = (float)$row->CurrentLAmount;
            $TaxId           = (string)$row->TaxId;
            $IsCounteract    = (bool)$row->IsCounteract;
            $OAmount         = (float)$row->OAmount;
            $LAmount         = (float)$row->LAmount;
            $VoucherCount    = (int)($row->VoucherCount ?? 0);
            $OtherVoucher    = (string)($row->OtherVoucher ?? '');
            $ProjectId       = (string)($row->ProjectId ?? '');
            $InvoiceNoRaw    = (string)($row->InvoiceNo ?? '');
            $comSupplierId   = (string)($row->comSupplierId ?? '');
            $VoucherType     = $row->VoucherType === null ? null : (int)$row->VoucherType;
            $InvoiceId       = (string)($row->InvoiceId ?? '');
            $TaxNo           = (string)($row->TaxNo ?? '');
            $WriteOffAmount  = (float)($row->WriteOffAmount ?? $OAmount);
            $CU_MaterialId   = (string)($row->CU_MaterialId ?? '');
            $FeeNoteShow     = (string)($row->FeeNoteShow ?? '');

            // 取得合約與作番名稱
            $ProjectName   = '';
            if (!empty($ProjectId)) {
                $proj = $dbT8->table('comProject')->select('ProjectName')->where('ProjectId', $ProjectId)->first();
                $ProjectName = $proj->ProjectName ?? '';
            }
            $CU_MaterialName = '';
            if (!empty($CU_MaterialId)) {
                $mat = $dbT8->table('comMaterialGroup')->select('MaterialName')->where('MaterialId', $CU_MaterialId)->first();
                $CU_MaterialName = $mat->MaterialName ?? '';
            }

            // 發票欄位清理：若空則清空 InvoiceId
            $InvoiceNo = trim($InvoiceNoRaw);
            $InvoiceNo = preg_replace('/\s+/', '', $InvoiceNo);

            // 費用說明補強
            if (empty($ProjectName) && !empty($CU_MaterialId)) {
                $FeeNoteShow = $CU_MaterialId . '_' . $FeeNoteShow;
            } elseif (!empty($ProjectName) && !empty($CU_MaterialId)) {
                $FeeNoteShow = $ProjectName . '(' . $CU_MaterialId . ')_' . $FeeNoteShow;
            }

            $detailRows[] = [
                "BillNo"         => $BillNo,
                "RowCode"        => $rowCode,
                "FeeDate"        => $FeeDate,
                "FeeTypeId"      => $FeeTypeId,
                "CurrId"         => $detailCurrId,
                "WriteOffId"     => $detailWriteOff,
                "Quantity"       => $Quantity,
                "Price"          => $Price,
                "CurrOAmount"    => $CurrOAmount,
                "CurrLAmount"    => $CurrentLAmount,
                "TaxId"          => $TaxId,
                "IsCounteract"   => $IsCounteract,
                "OAmount"        => $OAmount,
                "LAmount"        => $LAmount,
                "VoucherCount"   => $VoucherCount,
                "OtherVoucher"   => $OtherVoucher,
                "FeeNoteShow"    => $FeeNoteShow,
                "ProjectId"      => $ProjectId,
                "InvoiceNo"      => $InvoiceNo,
                "comSupplierId"  => $comSupplierId,
                "VoucherType"    => $VoucherType,
                "InvoiceId"      => $InvoiceId,
                "TaxNo"          => $TaxNo,
                "WriteOffAmount" => $WriteOffAmount,
                "CU_MaterialId"  => $CU_MaterialId,
            ];
        }

        $body = [
            [
                "name" => "glFeeWriteOff",
                "rows" => [[
                    "BillNo"           => $BillNo,
                    "BillDate"         => $BillDate,
                    "OrgId"            => "1000",
                    "TypeId"           => "CF",
                    "PaymentState"     => 0,
                    "UnPayOAmount"     => $OAmountWithTax,
                    "FOrgId"           => "1000",
                    "BizOrgId"         => "1000",
                    "CurrId"           => $CurrId,
                    "TransactId"       => $transactId,
                    "WriteOffId"       => $writeOffId,
                    "DeptId"           => $DeptId,
                    "GatheringPersonId"=> $GatheringPersonId,
                    "IsTaxBill"        => $IsTaxBill,
                    "OAmountWithTax"   => $OAmountWithTax,
                    "Balance"          => $OAmountWithTax,
                    "LBalance"         => $LAmountWithTax,
                    "IsContainTax"     => $IsContainTax,
                    // "CurrentState"   => $master->CurrentState, // 原生程式註解掉
                ]]
            ],
            [
                "name" => "glFeeWriteOffSub",
                "rows" => $detailRows
            ]
        ];

        return $body;
    }
    private function canPickAllDepartments(): bool
    {
        $user = Auth::user();
        // 會計 or 人資 or 各區行政助理（角色名以「助理」開頭）
        if ($user->isAccounting()
            || $user->isDepartByName('人力資源處')
            || $user->isDepartByName('勞安室')
            || $user->isDepartByName('庶務部')
            || $user->hasRole('超級管理員')
            || $user->hasRole('工事助理-組長')) {
            return true;
        }
        // 指定助理角色可選全部
        $allowedAssistantRoles = ['維保助理', '工事助理', '契約助理'];
        foreach ($allowedAssistantRoles as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }
        return false;
    }
    /**
     * 記錄主檔變更
     */
    private function logMainUpdate(
        int $ribId,
        array $original,
        array $updated
    ): void {
        $this->logService->logMainChanges(
            type: 'employee',
            key: $ribId,
            original: $original,
            updated: $updated,
            trackedFields: self::TRACKED_MAIN_FIELDS
        );
    }

    /**
     * 記錄明細變更
     */
    private function logDetailUpdate(
        int $ribId,
        int $rowCode,
        array $original,
        array $updated
    ): void {
        $this->logService->logDetailChanges(
            type: 'employee',
            key: $ribId,
            rowCode: $rowCode,
            original: $original,
            updated: $updated,
            trackedFields: self::TRACKED_DETAIL_FIELDS
        );
    }
    /**
     * 更新明細的幣別、匯率和本幣金額
     * @param int $ribId 主檔 ID
     * @param string|null $newCurrId 新幣別(可選,若提供則更新幣別和匯率)
     * @param int|null $rowCode 明細行號(可選,若提供則只更新該明細)
     */
    private function updateDetailCurrency(int $ribId, ?string $newCurrId = null, ?int $rowCode = null): void
    {
        $dbWMS = DB::connection('wms_old');

        // 如果提供了 rowCode,只更新該筆明細
        if ($rowCode !== null) {
            $detail = $dbWMS->table('rib_sub')
                ->where('rib_id', $ribId)
                ->where('RowCode', $rowCode)
                ->first(['OAmount', 'OAmountUnWithTax', 'OTax', 'CurrentLAmount', 'InvoiceDate']);

            if ($detail) {
                $updateData = [];

                // 如果提供新幣別,更新幣別和匯率
                if ($newCurrId !== null) {
                    $newRate = $this->getCurrencyRate($newCurrId, $detail->InvoiceDate);
                    $updateData['CurrId'] = $newCurrId;
                    $updateData['CurrentLAmount'] = $newRate;
                    $currentRate = $newRate;
                } else {
                    $currentRate = $detail->CurrentLAmount;
                }

                $updateData['LAmount'] = round($detail->OAmount * $currentRate, 0);
                $updateData['LAmountUnWithTax'] = round($detail->OAmountUnWithTax * $currentRate, 0);
                $updateData['LTax'] = round($detail->OTax * $currentRate, 0);

                $dbWMS->table('rib_sub')
                    ->where('rib_id', $ribId)
                    ->where('RowCode', $rowCode)
                    ->update($updateData);
            }
        } else {
            // 沒有提供 rowCode,更新所有明細
            $details = $dbWMS->table('rib_sub')
                ->where('rib_id', $ribId)
                ->get(['RowCode', 'OAmount', 'OAmountUnWithTax', 'OTax', 'CurrentLAmount', 'InvoiceDate']);

            foreach ($details as $detail) {
                $updateData = [];

                // 如果提供新幣別,更新幣別和匯率
                if ($newCurrId !== null) {
                    $newRate = $this->getCurrencyRate($newCurrId, $detail->InvoiceDate);
                    $updateData['CurrId'] = $newCurrId;
                    $updateData['CurrentLAmount'] = $newRate;
                    $currentRate = $newRate;
                } else {
                    $currentRate = $detail->CurrentLAmount;
                }

                // 更新本幣金額
                $updateData['LAmount'] = round($detail->OAmount * $currentRate, 0);
                $updateData['LAmountUnWithTax'] = round($detail->OAmountUnWithTax * $currentRate, 0);
                $updateData['LTax'] = round($detail->OTax * $currentRate, 0);

                $dbWMS->table('rib_sub')
                    ->where('rib_id', $ribId)
                    ->where('RowCode', $detail->RowCode)
                    ->update($updateData);
            }
        }
    }
    /**
     * 重新計算主檔的原幣/本幣總計
     */
    private function recalculateAmounts(int $ribId): object
    {
        $dbWMS = DB::connection('wms_old');

        // 檢查是否還有明細
        $hasDetails = $dbWMS->table('rib_sub')
            ->where('rib_id', $ribId)
            ->exists();

        if (!$hasDetails) {
            // 沒有明細時,全部歸零
            $dbWMS->table('rib')
                ->where('rib_id', $ribId)
                ->update([
                    'OAmountWithTax' => 0,
                    'UnPayOAmount' => 0,
                    'UnPaymentOAmt' => 0,
                    'Balance' => 0,
                    'OAmount' => 0,
                    'OTax' => 0,
                    'LAmountWithTax' => 0,
                    'UnPayLAmount' => 0,
                    'UnPaymentLAmt' => 0,
                    'LBalance' => 0,
                    'LAmount' => 0,
                    'LTax' => 0,
                ]);

            // 返回空值物件
            return (object) [
                'sumOAmount' => 0,
                'sumOTax' => 0,
                'sumOAmountUnWithTax' => 0,
                'sumLAmount' => 0,
                'sumLTax' => 0,
                'sumLAmountUnWithTax' => 0,
            ];
        }

        // 加總所有明細
        $amounts = $dbWMS->table('rib_sub')
            ->where('rib_id', $ribId)
            ->selectRaw('
            SUM(OAmount) as sumOAmount,
            SUM(OTax) as sumOTax,
            SUM(OAmountUnWithTax) as sumOAmountUnWithTax,
            SUM(LAmount) as sumLAmount,
            SUM(LTax) as sumLTax,
            SUM(LAmountUnWithTax) as sumLAmountUnWithTax
        ')
            ->first();

        // 更新主檔
        $dbWMS->table('rib')
            ->where('rib_id', $ribId)
            ->update([
                'OAmountWithTax' => $amounts->sumOAmount,
                'UnPayOAmount' => $amounts->sumOAmount,
                'UnPaymentOAmt' => $amounts->sumOAmount,
                'Balance' => $amounts->sumOAmount,
                'OAmount' => $amounts->sumOAmountUnWithTax,
                'OTax' => $amounts->sumOTax,
                'LAmountWithTax' => $amounts->sumLAmount,
                'UnPayLAmount' => $amounts->sumLAmount,
                'UnPaymentLAmt' => $amounts->sumLAmount,
                'LBalance' => $amounts->sumLAmount,
                'LAmount' => $amounts->sumLAmountUnWithTax,
                'LTax' => $amounts->sumLTax,
            ]);

        return $amounts;
    }
}
