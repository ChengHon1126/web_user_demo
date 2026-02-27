<?php

namespace App\Http\Controllers\business;

use App\Actions\Common\Users;
use App\Enums\Area;
use App\Http\Controllers\Controller;
use App\Models\Changes;
use App\Models\Facility as V2_Facility;
use App\Models\T8\ComBusinessPartner;
use App\Models\User;
use App\Models\WMS\CustomerMaster;
use App\Models\WMS\Facility;
use App\Models\WMS\Wipwholestatus;
use App\Services\ContractNewService;
use App\Services\FacilityNoService;
use App\Services\NewT8Service;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class ContractSignNewController extends Controller implements HasMiddleware
{
    //
    protected $contractMaintainService;
    protected $facilityNoService;
    protected $newT8Service;

    public const MENU_CODE = 'menu.4001.';

    public function __construct(
        ContractNewService $contractMaintainService,
        FacilityNoService $facilityNoService,
        NewT8Service $newT8Service,
        // MaintenanceBonusService $bonusService // ✅ 注入

    ) {
        $this->contractMaintainService = $contractMaintainService;
        $this->facilityNoService = $facilityNoService;
        $this->newT8Service = $newT8Service;
        // $this->maintenanceT8Service = $maintenanceT8Service;
        // $this->bonusService = $bonusService; // ✅ 儲存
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

        return view("pages.business.contract_sign_new.index", [
            'title' => '新梯合約簽回',
            'stitle' => '新梯合約簽回',
            'area_arr' => $area_arr,
            'director_arr' => $director_arr,
            'manager_arr' => $manager_arr,
            'maint_manager_arr' => $maint_manager_arr,
            'invoice_arr' => $invoice_arr,
            'tax_arr' => $tax_arr,
            'cities' => $cities,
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
        $user = auth()->user();
        $account_id = $user->account_id;
        $user_id = $user->id;
        $data = $request->all();
        $elevators = json_decode($data['elevators'], true) ?? [];
        $pay_arr = json_decode($data['pay_arr'], true) ?? [];
        DB::beginTransaction();
        try {
            $customer_id   = $this->handleCustomer($data, $account_id, $user_id);
            if ($customer_id == null) {
                throw new \RuntimeException('客戶資料處理失敗');
            }
            $facilityNos   = $this->handleFacilityNumbers($data, $elevators);
            if ($facilityNos === null || count($facilityNos) != count($elevators)) {
                throw new \RuntimeException('作番號處理失敗');
            }
            $this->createFacilities($data, $elevators, $facilityNos, $customer_id, $account_id, $user_id);
            $t8IncomePayload = $this->newT8Service->insert($data, $facilityNos, $customer_id, $account_id);
            ddd($elevators);

            // ddd($facilityNos);
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => '合約儲存成功',
                'facility_nos' => $facilityNos,
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('儲存合約失敗', [
                'data' => $data ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }


    /**
     * 處理客戶資料
     */
    private function handleCustomer(array $validatedData, string $account_id, string $user_id): ?string
    {
        $customer_id = $validatedData['customer_id'] ?? null;
        $create_customer_type = 'A';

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
    private function handleFacilityNumbers(array $validadartatedData, array $elevators): array
    {
        $facilityNos = [];
        $specsToGenerate = [];

        foreach ($elevators as $elevator) {
            $specsToGenerate[] = $elevator['spec'];
        }
        if (!empty($specsToGenerate)) {
            $facilityNos = $this->facilityNoService->makeMFacilityNo('M', $specsToGenerate, count($specsToGenerate));
            $newIndex = 0;
            // foreach ($facilityNos as $key => $fno) {
            //     if ($fno === null) {
            //         $facilityNos[$key] = $newNos[$newIndex++];
            //     }
            // }
        }
        return $facilityNos;
    }

    /**
     * 建立電梯資料
     */
    private function createFacilities(
        array $validatedData,
        array $elevators,
        array $facilityNos,
        string $customer_id,
        string $account_id,
        string $user_id
    ): void {
        $contractNo = $validatedData['contract_no'];
        $facilityAreaNo = $validatedData['facility_area_no'] ?? null;
        // $contract_master = ContractMaintMaster::updateOrCreate(
        //     [
        //         'contract_no' => $contractNo,
        //     ],
        //     [
        //         'customer_id' => $customer_id,
        //         'type' => 'B',
        //         'case_name' => $validatedData['case_name'],
        //         'salesman' => User::where('account_id', $validatedData['salesman'])->value('id') ?? null,
        //         'contract_start_date' => $validatedData['contract_begin_date'],
        //         'contract_end_date' => $validatedData['contract_end_date'],
        //         'maint_begin_date' => $maintBeginDate,
        //         'maint_end_date' => $maintEndDate,
        //         'payment_kind' => $validatedData['payment_kind'] ?? null,
        //         'pay_begin_date' => $validatedData['pay_begin_date'] ?? null,
        //         'address' => $validatedData['invoice_address'] ?? null,
        //         'total_price' => $validatedData['total_price'] ?? 0,
        //         'penalty_rules' => $validatedData['penalty_rules'] ?? null,
        //         'created_by' => $user_id,
        //         'updated_by' => $user_id,
        //     ]
        // );
        // $contract_master_id  = $contract_master->id;
        // ddd($facilitysssNos);
        foreach ($elevators as $key => $elevator) {
            $facilityNo = $facilityNos[$key] ?? null;
            if (!$facilityNo) {
                throw new Exception("電梯 #{$key} 缺少作番號");
            }
            // 建立 Facility
            Facility::create([
                'contractno' => $contractNo,
                'facilityno' => $facilityNo,
                'define' => 'M',
                'brand' => 23,
                'latitude' => $elevator['latitude'] ?? null,
                'longitude' => $elevator['longitude'] ?? null,
                'weight' => $elevator['item_weight'] ?? null,
                'numberofpassenger' => $elevator['person'] ?? null,
                'numberofstop' => $elevator['stop'] ?? null,
                'numberoffloor' => $elevator['floor'] ?? null,
                'opentype' => $elevator['item_op'] ?? null,
                'speed' => intval($elevator['speed'] ?? 0),
                'facility_kind' => $elevator['spec'] ?? null,
                'area' => $facilityAreaNo,
                'address' => $elevator['address'] ?? null,
                'repairtype' => 'A',
                'creater' => $account_id,
                'create_at' => now(),
            ]);

            // 建立 Wipwholestatus
            Wipwholestatus::create([
                'contract_type' => 'A',
                'renovate_type' => '',
                'contractno' => $contractNo,
                'facilityno' => $facilityNo,
                'salesid' => $validatedData['salesman'] ?? '',
                'warehouseid' => $validatedData['warehouseid'] ?? '',
                'accountid' => $contractNo,
                'custom' => $validatedData['case_name'],
                'latitude' => $elevator['latitude'] ?? null,
                'longitude' => $elevator['longitude'] ?? null,
                'weight' => $elevator['item_weight'] ?? null,
                'numberofpassenger' => $elevator['person'] ?? null,
                'numberoffloor' => $elevator['floor'] ?? null,
                'numberofstop' => $elevator['stop'] ?? null,
                'opentype' => $elevator['item_op'] ?? null,
                'speed' => intval($elevator['speed'] ?? 0),
                'facility_kind' => $elevator['spec'] ?? null,
                'area_no' => $validatedData['city_no'] ?? null,
                'facility_area_no' => $facilityAreaNo,
                'address' => $elevator['address'] ?? null,
                'qc_official_type' => 'QO',
                'facility_temp_no' => $key + 1,
                'contract_arrival_date' => $elevator['contract_arrival_date'] ?? null,
                'free_warranty_months' => $validadartatedData['free_warranty_months'] ?? null,
                'shengguanok_status_file_upload_at' => '',
            ]);
            $v2_facility = V2_Facility::create([
                'facility_no' => $facilityNo,
                'define' => 'M',
                'brand' => 23,
                'code_name' => $key + 1,
                'weight' => $elevator['item_weight'] ?? null,
                'persons' => $elevator['person'] ?? null,
                'stop' => $elevator['stop'] ?? null,
                'floors' => $elevator['floor'] ?? null,
                'opendoor' => $elevator['item_op'] ?? null,
                'speed' => intval($elevator['speed'] ?? 0),
                'facility_kind' => $elevator['spec'] ?? null,
                'area' => $facilityAreaNo,
                'address' => $elevator['address'] ?? null,
                'latitude' => $elevator['latitude'] ?? null,
                'longitude' => $elevator['longitude'] ?? null,
                'created_by' => $user_id,
                'updated_by' => $user_id,
            ]);
            // $v2_facility_id = $v2_facility->id;
            // ContractMaintDetail::create([
            //     'contract_master_id' => $contract_master_id,
            //     'facility_id' => $v2_facility_id,
            //     'maintain_months' => $elevator['maintain_months'],
            //     'amount' => $elevator['contract_price'],
            //     'human_fee' => $elevator['human_fee'] ?? null,
            //     'maintain_method' => $elevator['maintain_method'] ?? null,
            //     'maintain_times' => self::MAINTAIN_TIMES[$elevator['maintain_period']] ?? null,
            //     'created_by' => $user_id,
            //     'updated_by' => $user_id,
            // ]);
        }
    }
}
