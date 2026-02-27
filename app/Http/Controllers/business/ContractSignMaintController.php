<?php
// filepath: /home/cheng/wms_v2/app/Http/Controllers/business/ContractSignMaintController.php

namespace App\Http\Controllers\business;

use App\Actions\Common\T8;
use App\Actions\Common\Users;
use Exception;
use App\Traits\ContractValidationRules;
use App\Enums\Area;
use App\Http\Controllers\Controller;
use App\Models\Changes;
use App\Models\ContractMaintDetail;
use App\Models\ContractMaintMaster;
use App\Models\Facility as V2_Facility;
use App\Models\Files;
use App\Models\T8\ComBusinessPartner;
use App\Models\T8\ComFeeType;
use App\Models\T8\ComMaterial;
use App\Models\T8\SalIncomeApplyMaster;
use App\Models\User;
use App\Models\WMS\Account;
use App\Models\WMS\ConMaintanceExamineClear;
use App\Models\WMS\Contract;
use App\Models\WMS\ContractBSignedBack;
use App\Models\WMS\CustomerMaster;
use App\Models\WMS\Facility;
use App\Models\WMS\LicenseLog;
use App\Models\WMS\Schedule;
use App\Models\WMS\Wipwholestatus;
use App\Services\ComboNoGenerator;
use App\Services\ContractMaintainService;
use App\Services\FacilityNoService;
use App\Services\MaintenanceBonusService;
use App\Services\MaintenanceT8Service;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class ContractSignMaintController extends Controller implements HasMiddleware
{
    use ContractValidationRules;

    protected $contractMaintainService;
    protected $facilityNoService;
    protected $maintenanceT8Service;
    protected $bonusService;

    public const MENU_CODE = 'menu.4003.';

    // ✅ 常數定義
    private const MAINTAIN_TIMES = [
        '1' => 'em',    // 月保
        '2' => 'bw',    // 雙周保
        '3' => 'eq',    // 季保
        '4' => 'hy',    // 季保
        '5' => 'hf',    // 半年保
        '6' => 'es',    // 扶梯月保養
        '7' => 'four'   // 三月保
    ];

    private const CONTRACT_KIND = [
        'new' => 1,
        'free_to_charge' => 2,
        'renew_priceissue' => 3,
        'longcontract_m1_free_charge' => 4
    ];

    public function __construct(
        ContractMaintainService $contractMaintainService,
        FacilityNoService $facilityNoService,
        MaintenanceT8Service $maintenanceT8Service,
        MaintenanceBonusService $bonusService // ✅ 注入

    ) {
        $this->contractMaintainService = $contractMaintainService;
        $this->facilityNoService = $facilityNoService;
        $this->maintenanceT8Service = $maintenanceT8Service;
        $this->bonusService = $bonusService; // ✅ 儲存
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . self::MENU_CODE . 'view', only: ['index']),
        ];
    }

    public function index()
    {
        $area_arr = Area::toArray();

        $director = Role::findByName('營銷處-處長');
        $director_arr = $director->users;

        $manage = Role::findByName('契約部-經理');
        $manager_other = Role::findByName('契約部-資深經理');
        $manager_arr = $manage->users->merge($manager_other->users);

        $maint_manage = Role::findByName('維修保養部-經理');
        $maint_manager_arr = $maint_manage->users;

        $cities = Area::getCityAndDistricts();
        $workhouse_users = Users::GetWarehouses();
        $invoice_arr = ComBusinessPartner::distinct()->pluck('EnterpriseName');
        $tax_arr = ComBusinessPartner::distinct()->pluck('TaxNo');

        $pay_arr = ComFeeType::select('FeeTypeId', 'FeeTypeName', 'StageCount')
            ->where('TypeId', 'A40')
            ->where('FeeTypeName', 'like', '%保養收入%')
            ->orderBy('StageCount')
            ->get();

        return view("pages.business.contract_sign_maint.contract-sign-maint-index", [
            'title' => '保養合約簽回',
            'stitle' => '保養合約簽回',
            'area_arr' => $area_arr,
            'director_arr' => $director_arr,
            'manager_arr' => $manager_arr,
            'pay_arr' => $pay_arr,
            'maint_manager_arr' => $maint_manager_arr,
            'invoice_arr' => $invoice_arr,
            'tax_arr' => $tax_arr,
            'cities' => $cities,
            // 'brand_arr' => $elevator_brand,
            'workhouse_users' => $workhouse_users,
        ]);
    }

    public function load($contractNo)
    {
        try {
            $account_id = auth()->user()->account_id;
            $result = $this->contractMaintainService->handle($contractNo, $account_id);

            return response()->json([
                'status' => 'success',
                'data' => $result,
            ]);
        } catch (Exception $e) {
            Log::error('載入合約失敗', [
                'contract_no' => $contractNo,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate(
                $this->getContractValidationRules(),
                $this->getContractValidationMessages()
            );
            $this->validateContractData($request);


            $user = auth()->user();
            $account_id = $user->account_id;
            $user_id = $user->id;
            $files = $request->file('files', []);
            $elevators = json_decode($validatedData['elevators'], true) ?? [];
            $contract_type = $validatedData['contract_type'];

            // 續約+長約送M1 = 長約
            if ($contract_type == 'longcontract_m1_free_charge_renew') {
                $contract_type = 'longcontract_m1_free_charge';
            }
            // $facilityNos = [
            //     '4TX179201',
            //     '4TX179202',
            //     '4TX179203',
            //     '4TX179204',
            // ]; // for test   
            // $bonus = $this->bonusService->calculate($validatedData, $elevators, $facilityNos);
            // ddd($bonus);
            // 1) 本地資料：用 transaction 保證一致性
            [$facilityNos, $contractB, $t8Payloads] = DB::transaction(function () use ($validatedData, $elevators, $contract_type, $account_id, $user_id, $files) {
                $customer_id   = $this->handleCustomer($validatedData, $account_id, $user_id);
                if ($customer_id == null) {
                    throw new \RuntimeException('客戶資料處理失敗');
                }

                $facilityNos   = $this->handleFacilityNumbers($contract_type, $validatedData, $elevators);
                if ($facilityNos === null || count($facilityNos) != count($elevators)) {
                    throw new \RuntimeException('作番號處理失敗');
                }
                $t8IncomePayload = $this->maintenanceT8Service->insert($validatedData, $facilityNos, $customer_id, $account_id);
                $this->createFacilities(
                    $validatedData,
                    $elevators,
                    $facilityNos,
                    $contract_type,
                    $customer_id,
                    $account_id,
                    $user_id
                );

                // 計算獎金
                $bonus = $this->bonusService->calculate($validatedData, $elevators, $facilityNos);
                if (($bonus['status'] ?? true) === false) {
                    throw new \RuntimeException($bonus['message'] ?? '獎金計算失敗');
                }
                // ddd($bonus);
                if ($contract_type == 'new' || $contract_type == 'longcontract_m1_free_charge') {
                    $this->createAccount($validatedData, $account_id);
                }

                $contractB = $this->createContracts($validatedData, $customer_id, $contract_type, $account_id);


                $t8FreeM1Payload = null;
                if ($contract_type === 'longcontract_m1_free_charge') {
                    $t8FreeM1Payload = $this->maintenanceT8Service->insertFreeeM1($validatedData, $facilityNos, $customer_id, $account_id);
                }

                return [$facilityNos, $contractB, compact('t8IncomePayload', 't8FreeM1Payload')];
            });

            // 2) 外部 T8 API：在 transaction 之外執行
            // 2.1 收入單
            if (($t8Payloads['t8IncomePayload']['status'] ?? null) != '1') {
                // 可選擇直接回應錯誤或改成背景重試
                return response()->json(['success' => false, 'message' => 'T8資料建立失敗（payload）'], 500);
            }

            $api_route = '/V1/SALINCOMEAPPLY/PostERPData';
            $t8_api = T8::T8_insert($t8Payloads['t8IncomePayload']['api_data'], $api_route);
            if (($t8_api['Status'] ?? '') !== 'Success') {
                // 建議：改用 queue 重試，不要 rollback 本地資料
                return response()->json(['success' => false, 'message' => 'T8 保養合約 資料建立失敗: ' . ($t8_api['ErrorMsg'] ?? '未知錯誤')], 502);
            }

            // 2.2 長約 M1 免費（續約）可選擇背景送出
            if (!empty($t8Payloads['t8FreeM1Payload'])) {
                $api_route = '/V1/SALSALESORDER/PostERPData';
                $t8_ree_M1_api = T8::T8_insert($t8Payloads['t8FreeM1Payload']['api_data'], $api_route);
                if (($t8_ree_M1_api['Status'] ?? '') !== 'Success') {
                    return response()->json(['success' => false, 'message' => 'T8 保養合約 資料建立失敗: ' . ($t8_ree_M1_api['ErrorMsg'] ?? '未知錯誤')], 502);
                }
            }

            // 3) 檔案上傳（可丟到 queue）
            if (!empty($files)) {
                $id = SalIncomeApplyMaster::where('BillNo', $validatedData['contract_no'])->value('InternalId');
                if (!$id) {
                    Log::warning('找不到 T8 應收單 InternalId，檔案暫不上傳');
                    return response()->json(['success' => false, 'message' => '找不到 T8 應收單 InternalId，檔案暫不上傳'], 502);
                } else {
                    foreach ($files as $file) {
                        $file_name = $file->getClientOriginalName();
                        $Size = $file->getSize();
                        $ByteString = bin2hex(file_get_contents($file->getRealPath()));
                        $api_data = [
                            'ProgID' => 'salIncomeApply',
                            'InternalId' => $id,
                            'FileName' => $file_name,
                            'AccessoryTypeId' => '10',
                            'tableIndex' => '-1',
                            'rowCode' => '-1',
                            'Size' => $Size,
                            'ByteString' => $ByteString
                        ];
                        $T8_insert_file = T8::T8_insert($api_data, '/AttachFile');
                        if (($T8_insert_file['Status'] ?? '') !== 'Success') {
                            return response()->json(['success' => false, 'message' => 'T8 保養合約 資料建立失敗: ' . ($T8_insert_file['ErrorMsg'] ?? '未知錯誤')], 502);
                        }
                        // 本地備份
                        Files::storeFile($file, $contractB, 'contract_files');
                    }
                }
            }


            // $recipients = $user->email;
            // $cc = User::where('account_id', $validatedData['maint_manager'])->value('email');
            // $subject = $validatedData['contract_no'] . '-' . $validatedData['case_name'] . ' 合約存取成功';
            // Mail::send(function ($message) use ($recipients, $subject, $cc) {
            //     $message->to($recipients)
            //         ->subject($subject)
            //         ->cc($cc)
            //         ->setBody('合約資料儲存成功，請保養經理安排保養計畫', 'text/html');
            // });


            return response()->json(['success' => true, 'message' => '合約資料已成功儲存']);
        } catch (\Throwable $e) {
            // log::error('合約資料儲存失敗', [
            //     'error' => $e->getMessage(),
            //     'trace' => $e->getTraceAsString(),
            // ]);
            Log::channel('contract')->error('合約資料儲存失敗', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'status' => 'error',
                'message' => '合約資料儲存失敗: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 處理客戶資料
     */
    private function handleCustomer(array $validatedData, string $account_id, string $user_id): ?string
    {
        $customer_id = $validatedData['customer_id'] ?? null;
        $create_customer_type = 'B';

        // ✅ 準備客戶資料
        $customerData = [
            'kind' => $create_customer_type,
            'customer_kind' => $validatedData['customer_type'],
            'invoice' => $validatedData['customer'],
            'tax' => $validatedData['uscc'] ?? null,
            'company_address' => $validatedData['invoice_address'],
            'person_name' => $validatedData['person_name'],
            'person_address' => $validatedData['contact_address'],
            'person_phone' => $validatedData['person_phone'],
            'customer_type' => '1',
            'salesman' => $validatedData['salesman'] ?? '',
        ];
        if (!$customer_id) {
            // ✅ 新增客戶
            $customer_id = BusinessController::CreateCustomerNo($create_customer_type, $validatedData['city']);
            if (!$customer_id) {
                // throw new Exception('無法產生客戶編號');
                return null;
            }

            CustomerMaster::create(array_merge($customerData, [
                'customer_no' => $customer_id,
                'created_by' => $account_id,
                'updated_by' => $account_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        } else {
            // ✅ 更新客戶 (只更新有變動的欄位)
            $customer = CustomerMaster::where('customer_no', $customer_id)->first();

            if (!$customer) {
                CustomerMaster::create(array_merge($customerData, [
                    'customer_no' => $customer_id,
                    'created_by' => $account_id,
                    'updated_by' => $account_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
                return $customer_id;
            }

            // ✅ 比較欄位,找出有變動的部分
            $updatedFields = [];
            foreach ($customerData as $field => $value) {
                if ($customer->$field != $value) {
                    $updatedFields[$field] = [
                        'old' => $customer->$field,
                        'new' => $value,
                    ];
                    Changes::create([
                        'table' => 'customer_master',
                        'key' => $customer->id,
                        'field_name' => $field,
                        'old_value' => $customer->$field,
                        'new_value' => $value,
                        'changed_by' => $account_id,
                        'first_status' => 1,
                        'applicant_id' => $user_id,
                        'applied_at' => now(),
                    ]);
                    $customer->$field = $value;
                }
            }

            // ✅ 有變動才更新
            if (!empty($updatedFields)) {
                $customer->updated_by = $account_id;
                $customer->updated_at = now();
                $customer->save();
            }
        }

        return $customer_id;
    }

    /**
     * 處理作番號
     */
    private function handleFacilityNumbers(string $contract_type, array $validatedData, array $elevators): array
    {
        $facilityNos = [];
        $specsToGenerate = [];
        $elevators = json_decode($validatedData['elevators'], true);
        switch ($contract_type) {
            case 'renew_priceissue':
                // 續約:使用舊作番號
                $this->validateRenewContract($validatedData['contract_no'], $elevators);
                foreach ($elevators as $elevator) {
                    $facilityNos[] = $elevator['old_facility_no'];
                }
                break;

            case 'free_to_charge':
                // 免費轉收費:使用舊作番號
                foreach ($elevators as $elevator) {
                    if (empty($elevator['old_facility_no'])) {
                        throw new Exception('免費轉收費必須提供原作番號');
                    }
                    $facilityNos[] = $elevator['old_facility_no'];
                }
                break;

            case 'longcontract_m1_free_charge_renew':
                // 長約M1免費續約:部分用舊作番,部分產生新作番
                foreach ($elevators as $elevator) {
                    if (!empty($elevator['old_facility_no'])) {
                        $facilityNos[] = $elevator['old_facility_no'];
                    } else {
                        $facilityNos[] = null;
                        $specsToGenerate[] = $elevator['spec'];
                    }
                }

                if (!empty($specsToGenerate)) {
                    $newNos = $this->facilityNoService->makeBFacilityNo('T', $specsToGenerate, count($specsToGenerate));
                    $newIndex = 0;
                    foreach ($facilityNos as $key => $fno) {
                        if ($fno === null) {
                            $facilityNos[$key] = $newNos[$newIndex++];
                        }
                    }
                }
                break;

            default:
                $apply_key = null;
                // 新約:產生新作番號
                foreach ($elevators as $elevator) {
                    $apply_key = $elevator['apply_key'];
                    if (!empty($elevator['old_facility_no'])) {
                        $facilityNos[] = $elevator['old_facility_no'];
                    } else {
                        $facilityNos[] = null;
                        $specsToGenerate[] = $elevator['spec'];
                    }
                }
                if (!empty($specsToGenerate)) {
                    $clear = ConMaintanceExamineClear::select('apply_key', 'old_facility_no')->where('apply_key', $apply_key)->get();
                    // ddd($clear);
                    $newNos = $this->facilityNoService->makeBFacilityNo('T', $specsToGenerate, count($specsToGenerate));
                    $newIndex = 0;
                    foreach ($facilityNos as $key => $fno) {
                        if ($fno === null) {
                            $facilityNos[$key] = $newNos[$newIndex++];
                        }
                    }
                }
                break;
        }

        // ddd($facilityNos);
        return $facilityNos;
    }

    /**
     * 驗證續約合約
     */
    private function validateRenewContract(string $contractNo, array $elevators): void
    {
        // 特殊案例處理
        if ($contractNo == 'M230425-3') {
            return;
        }

        $previousContractNo = $this->getPreviousContract($contractNo);
        if ($previousContractNo === false) {
            throw new Exception('續約合約號錯誤');
        }

        // 檢查原合約是否存在
        // $checkOriContract = SalIncomeApplyDetail::where('BillNo', $previousContractNo)
        //     ->orWhere('ProjectId', $contractNo)
        //     ->count();

        // if ($checkOriContract == 0) {
        //     throw new Exception('請確認合約狀態是否為"續約",T8無此合約資料');
        // }

        // 檢查作番號是否在產品集成中
        foreach ($elevators as $elevator) {
            $fno = $elevator['old_facility_no'];
            $checkNoInMaterial = ComMaterial::where('MaterialId', $fno)->exists();

            if (!$checkNoInMaterial) {
                throw new Exception("原合約的作番: {$fno} 在產品集成無資料,請確認");
            }
        }
    }

    /**
     * 建立 Account
     */
    private function createAccount(array $validatedData, string $account_id): void
    {
        Account::create([
            'accounttype' => 'A',
            'accountid' => $validatedData['contract_no'],
            'pwd' => '123',
            'name' => $validatedData['case_name'],
            'tel' => $validatedData['person_phone'],
            'creater' => $account_id,
            'create_at' => now(),
        ]);
    }

    /**
     * 建立電梯資料
     */
    private function createFacilities(
        array $validatedData,
        array $elevators,
        array $facilityNos,
        string $contract_type,
        string $customer_id,
        string $account_id,
        string $user_id
    ): void {
        $contractNo = $validatedData['contract_no'];
        $maintBeginDate = $validatedData['maint_begin_date'];
        $maintEndDate = $validatedData['maint_end_date'];
        $facilityAreaNo = $validatedData['facility_area_no'] ?? null;
        $contract_master = ContractMaintMaster::updateOrCreate(
            [
                'contract_no' => $contractNo,
            ],
            [
                'customer_id' => $customer_id,
                'type' => 'B',
                'case_name' => $validatedData['case_name'],
                'salesman' => User::where('account_id', $validatedData['salesman'])->value('id') ?? null,
                'contract_start_date' => $validatedData['contract_begin_date'],
                'contract_end_date' => $validatedData['contract_end_date'],
                'maint_begin_date' => $maintBeginDate,
                'maint_end_date' => $maintEndDate,
                'payment_kind' => $validatedData['payment_kind'] ?? null,
                'pay_begin_date' => $validatedData['pay_begin_date'] ?? null,
                'address' => $validatedData['invoice_address'] ?? null,
                'total_price' => $validatedData['total_price'] ?? 0,
                'penalty_rules' => $validatedData['penalty_rules'] ?? null,
                'created_by' => $user_id,
                'updated_by' => $user_id,
            ]
        );
        $contract_master_id  = $contract_master->id;
        foreach ($elevators as $key => $elevator) {
            $facilityNo = $facilityNos[$key] ?? null;
            if (!$facilityNo) {
                throw new Exception("電梯 #{$key} 缺少作番號");
            }

            // 產生保養排程
            $time = $elevator['maintain_period'];
            $maintTimes = self::MAINTAIN_TIMES[$time];

            $generator = ComboNoGenerator::create($maintTimes, $maintBeginDate, $maintEndDate);
            $schedules = $generator->generate();

            foreach ($schedules as $schedule) {
                Schedule::updateOrCreate(
                    [
                        'contractno' => $contractNo,
                        'facilityno' => $facilityNo,
                        'combono' => $schedule['code'],
                        'duedate' => $schedule['date'],
                    ],
                    [
                        'creater' => $account_id,
                        'create_at' => now(),
                    ]
                );
            }
            $completion_year = $elevator['completion_year'] + 1911;
            // 建立 Facility
            Facility::firstOrCreate([
                'contractno' => $contractNo,
                'facilityno' => $facilityNo,
            ], [
                'define' => 'B',
                'brand' => $elevator['code_name'] ?? null,
                'latitude' => $elevator['latitude'] ?? null,
                'longitude' => $elevator['longitude'] ?? null,
                'weight' => $elevator['weight'] ?? null,
                'numberofpassenger' => $elevator['persons'] ?? null,
                'numberofstop' => $elevator['stop'] ?? null,
                'numberoffloor' => $elevator['floors'] ?? null,
                'opentype' => $elevator['opendoor'] ?? null,
                'speed' => intval($elevator['speed'] ?? 0),
                'facility_kind' => $elevator['spec'] ?? null,
                'area' => $facilityAreaNo,
                'address' => $elevator['address'] ?? null,
                'repairtype' => 'A',
                'maintainance' => $elevator['maintain_method'],
                'creater' => $account_id,
                'create_at' => now(),
                'human_fee' => $elevator['human_fee'] ?? null,
                'load_test_fee' => $elevator['load_test_fee'] ?? null,
                'inspection_fee' => $elevator['inspection_fee'] ?? null,
                'equipment_code_date' => $elevator['useful_date'] ?? null,
                'completion_year' => $completion_year ?? null,
                'license_id' => $elevator['license_id'] ?? null,
                'maintainance_times' => $maintTimes,
            ]);

            // 建立許可證記錄 (扶梯除外)
            if ($time != 6) {
                // 價格處理：空字串/非數值 -> null；數值 -> 轉 int
                $inspectionFee = $elevator['inspection_fee'] ?? null;
                $price = (is_numeric($inspectionFee) && $inspectionFee !== '') ? (int)$inspectionFee : null;

                // 日期處理：空字串 -> null（避免無效日期）
                $licensedate = $elevator['useful_date'] ?? null;
                if ($licensedate === '') {
                    $licensedate = null;
                }

                LicenseLog::create([
                    'license_id' => $elevator['license_id'] ?? null,
                    'facilityno' => $facilityNo,
                    'define' => 'B',
                    'contractno' => $contractNo,
                    'equipment_code' => $elevator['equipment_code'] ?? null,
                    'licensedate' => $licensedate,
                    'data_source' => 'f',
                    'price' => $price,
                    'created_by' => $account_id,
                    'created_at' => now(),
                ]);
            }

            // 長約M1免費:建立 Wipwholestatus
            if ($contract_type == 'longcontract_m1_free_charge') {
                Wipwholestatus::firstOrCreate([
                    'contractno' => $contractNo,
                    'facilityno' => $facilityNo,
                ], [
                    'contract_type' => 'B',
                    'renovate_type' => '["M1"]',
                    'salesid' => $validatedData['salesman'] ?? '',
                    'warehouseid' => $validatedData['warehouseid'] ?? '',
                    'accountid' => $contractNo,
                    'custom' => $validatedData['case_name'],
                    'latitude' => $elevator['latitude'] ?? null,
                    'longitude' => $elevator['longitude'] ?? null,
                    'weight' => $elevator['weight'] ?? null,
                    'numberofpassenger' => $elevator['persons'] ?? null,
                    'numberoffloor' => $elevator['floors'] ?? null,
                    'numberofstop' => $elevator['stop'] ?? null,
                    'opentype' => $elevator['opendoor'] ?? null,
                    'speed' => intval($elevator['speed'] ?? 0),
                    'facility_kind' => $elevator['spec'] ?? null,
                    'area_no' => $validatedData['city_no'] ?? null,
                    'facility_area_no' => $facilityAreaNo,
                    'address' => $elevator['address'] ?? null,
                    'qc_official_type' => 'QO',
                    'facility_temp_no' => $key + 1,
                    'contract_arrival_date' => $elevator['contract_arrival_date'] ?? null,
                    'free_warranty_months' => 0,
                    'shengguanok_status_file_upload_at' => '',
                    'outsourcer_contract_file_remark' => '',
                ]);
            }

            $v2_facility = V2_Facility::firstOrCreate([
                'facility_no' => $facilityNo,
            ], [
                'brand' => $elevator['code_name'] ?? null,
                'code_name' => $key + 1,
                'weight' => $elevator['weight'] ?? null,
                'persons' => $elevator['persons'] ?? null,
                'stop' => $elevator['stop'] ?? null,
                'floors' => $elevator['floors'] ?? null,
                'opendoor' => $elevator['opendoor'] ?? null,
                'speed' => intval($elevator['speed'] ?? 0),
                'facility_kind' => $elevator['spec'] ?? null,
                'area' => $facilityAreaNo,
                'address' => $elevator['address'] ?? null,
                'latitude' => $elevator['latitude'] ?? null,
                'longitude' => $elevator['longitude'] ?? null,
                'license_id' => $elevator['license_id'] ?? null,
                'equipment_code' => $elevator['equipment_code'] ?? null,
                'completion_year' => $completion_year,
                'useful_date' => $elevator['useful_date'] ?? null,
                'created_by' => $user_id,
                'updated_by' => $user_id,
            ]);
            $v2_facility_id = $v2_facility->id;
            ContractMaintDetail::create([
                'contract_master_id' => $contract_master_id,
                'facility_id' => $v2_facility_id,
                'maintain_months' => $elevator['maintain_months'],
                'amount' => $elevator['contract_price'],
                'human_fee' => $elevator['human_fee'] ?? null,
                'maintain_method' => $elevator['maintain_method'] ?? null,
                'maintain_times' => self::MAINTAIN_TIMES[$elevator['maintain_period']] ?? null,
                'created_by' => $user_id,
                'updated_by' => $user_id,
            ]);
        }
    }

    /**
     * 建立合約資料
     */
    private function createContracts(array $validatedData, string $customer_id, string $contract_type, string $account_id)
    {
        $contractNo = $validatedData['contract_no'];
        $contractBExisting = ContractBSignedBack::where('contract_no', $contractNo)->first();
        if ($contractBExisting) {
            return $contractBExisting;
        }
        // 建立 ContractBSignedBack
        $contractB = ContractBSignedBack::firstOrCreate([
            'contract_no' => $contractNo,

        ], [
            'contract_kind' => self::CONTRACT_KIND[$contract_type],
            'contract_type' => 'B',
            'company' => $validatedData['case_name'],
            'salesperson' => $validatedData['salesman'] ?? '',
            'contract_start_date' => $validatedData['contract_begin_date'],
            'contract_end_date' => $validatedData['contract_end_date'],
            'area' => $validatedData['city_no'] ?? null,
            'address' => $validatedData['invoice_address'],
            'signing_date' => $validatedData['sign_date'],
            'total_price' => $validatedData['total_price'],
            'payType' => $validatedData['payment_kind'] ?? null,
            'created_at' => now(),
            'created_by' => $account_id,
            'updated_at' => now(),
            'updated_by' => $account_id,
        ]);


        // 建立 Contract
        Contract::firstOrCreate([
            'contractno' => $contractNo,
        ], [
            'company' => $validatedData['customer'],
            'case_name' => $validatedData['case_name'],
            'taxid' => $validatedData['uscc'] ?? null,
            'address' => $validatedData['invoice_address'],
            'tel' => $contractNo,
            'promiser' => $validatedData['person_name'],
            'contractperson' => $validatedData['person_name'],
            'contractaddress' => $validatedData['contact_address'],
            'contracttel' => $validatedData['person_phone'],
            'contract_employee' => $validatedData['salesman'] ?? '',
            'start_date' => $validatedData['contract_begin_date'],
            'end_date' => $validatedData['contract_end_date'],
            'creater' => $account_id,
            'create_at' => now(),
            'customerid' => $customer_id,
        ]);
        return $contractB;
    }

    /**
     * 取得上一個合約編號
     */
    private function getPreviousContract(string $contract_no)
    {
        if (strpos($contract_no, '-') !== false) {
            $no = explode('-', $contract_no);
            if ($no[1] - 1 == 0) {
                return $no[0];
            } else {
                return $no[0] . '-' . ($no[1] - 1);
            }
        } else {
            return $contract_no;
        }
    }
}
