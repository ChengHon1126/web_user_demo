<?php

namespace App\Http\Controllers\business;

use App\Http\Controllers\Controller;
use App\Models\T8\ComCustomer;
use App\Models\WMS\CustomerMaster;
use App\Models\WMS\Sequence;
use App\Services\ContractNoGenerator;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BusinessController extends Controller
{
    private  $contractService;

    public function __construct(ContractNoGenerator $contractService)
    {
        $this->contractService = $contractService;
    }
    // 客戶查詢
    public function searchCustomer(Request $request)
    {
        $customer = $request->input('customer', '');
        $uscc = $request->input('uscc', '');
        if (empty($customer) && empty($uscc)) {
            return response()->json([
                'status' => 'error',
                'message' => '請提供客戶名稱或統編進行查詢',
            ], 400);
        }
        $customers = ComCustomer::leftJoin('comBusinessPartner', 'comCustomer.BizPartnerId', '=', 'comBusinessPartner.BizPartnerId')
            ->select(
                'comCustomer.BizPartnerId as customer_no',
                'comCustomer.InvoiceAddress as company_address',
                'comBusinessPartner.TaxNo as tax',
                'comBusinessPartner.EnterpriseName as invoice',
                'comBusinessPartner.WorkTelNo as person_phone',
            )->where(function ($q) use ($customer, $uscc) {
                if (!empty($customer)) {
                    $q->where('comBusinessPartner.EnterpriseName', 'like', "%$customer%");
                }
                if (!empty($uscc)) {
                    $q->orWhere('comBusinessPartner.TaxNo', 'like', "%$uscc%");
                }
            })
            ->limit(50)  // 🔧 限制筆數避免資料過多
            ->get();


        return view('pages.business.components.customer-search-modal', [
            'customers' => $customers,
            'invoice' => $customer,
            'tax' => $uscc,
        ]);
    }
    public function serachInvoice(Request $request)
    {
        $invoice = $request->input('invoice');

        $customers = CustomerMaster::select(
            'invoice',
            'tax',
            'company_address', // 發票地址
            'person_name',
            'person_phone'
        )
            ->where('invoice', 'like', "%$invoice%")
            ->limit(50)  // 🔧 限制筆數避免資料過多
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $customers,
            'count' => $customers->count(),
        ]);
    }
    // 郵遞區號查詢
    public function searchPostalCode(Request $request)
    {
        $address = $request->input('address');
        if (!$address || strlen($address) < 5) {
            return response()->json([
                'status' => 'error',
                'message' => '地址長度不足',
            ], 400);
        }
        try {
            // 方法 1: 使用中華郵政 API (免費)
            $postalCode = $this->getPostalCodeFromCHPost($address);
            if ($postalCode) {
                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'postal_code' => $postalCode,
                        'address' => $address,
                    ],
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => '查無此地址的郵遞區號',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => '查詢失敗: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function searchLongAndLat(Request $request)
    {
        $address = $request->input('address');
        if (!$address || strlen($address) < 5) {
            return response()->json([
                'status' => 'error',
                'message' => '地址長度不足',
            ], 400);
        }
        try {
            // 使用 Google Maps Geocoding API 查詢經緯度
            $apiKey = env('GOOGLE_MAPS_API_KEY');
            // ddd($apiKey);
            // api/getLatitudeAndLongitude.php?address=
            $response = Http::timeout(5)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'address' => $address,
                'key' => $apiKey,
                'language' => 'zh-TW',
            ]);
            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['results'][0])) {
                    $location = $data['results'][0]['geometry']['location'];
                    return response()->json([
                        'status' => 'success',
                        'data' => [
                            'latitude' => $location['lat'],
                            'longitude' => $location['lng'],
                        ],
                    ]);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => '查無此地址的經緯度',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => '查詢失敗: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function getPostalCodeFromCHPost($address)
    {
        try {
            // 使用中華郵政 3+3 郵遞區號查詢 API
            $response = Http::timeout(5)->get('https://zip5.5432.tw/zip5json.py', [
                'adrs' => $address,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                // dd($data);

                // 根據 API 回應格式調整
                if (isset($data['zipcode6'])) {
                    return $data['zipcode6'];
                }
                if (isset($data[0]['zipcode6'])) {
                    return $data[0]['zipcode6'];
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('郵遞區號查詢失敗: ' . $e->getMessage());
            return null;
        }
    }
    /////////////////////////////////////////////////////////////////
    // 建立客戶編號
    public static function CreateCustomerNo($type, $cityCode)
    {
        $isUnique = false;
        $customerNo = '';
        while (!$isUnique) {
            if ($type == 'A') {
                $no = self::getNextFacilitySeq('csA_vol_no');
            } else if ($type == 'B') {
                $no = self::getNextFacilitySeq('csB_vol_no');
            } else {
                throw new Exception("Invalid customer type");
            }

            $padNo = str_pad($no, 5, 0, STR_PAD_LEFT);
            $padCityCode = str_pad($cityCode, 2, 0, STR_PAD_LEFT);
            $customerNo = $type . $padCityCode . $padNo;

            $count = CustomerMaster::where('customer_no', $customerNo)->count();
            if ($count == 0) {
                $isUnique = true;
            } else {
                $seqName = ($type == 'A') ? 'csA_vol_no' : 'csB_vol_no';
                self::updateSeq($seqName);
            }
        }

        return $customerNo;
    }

    // 取得流水號
    public static function getNextFacilitySeq($seq_name)
    {
        $result = Sequence::where('seq_name', $seq_name)->first();
        if (!$result) {
            throw new Exception("Sequence not found: " . $seq_name);
        }

        return $result['current_val'];
    }

    public static function updateSeq($seq_name)
    {
        $no = self::getNextFacilitySeq($seq_name);
        $current_val = ($no + 1);
        $sequence = Sequence::where('seq_name', $seq_name)
            ->update(['current_val' => $current_val]);
        if (!$sequence) {
            throw new Exception("Failed to update sequence: " . $seq_name);
        }
    }
    /////////////////////////////////////////////////////////////////
    // 新增合約號
    public function createNewContractNo(Request $request)
    {
        $type = $request->input('type');
        $idx = $request->input('idx', 1);

        if (!in_array($type, ['N', 'B'])) {
            return response()->json([
                'success' => false,
                'message' => '無效的合約類型',
            ], 400);
        }
        $contractno_arr = [];
        for ($i = 0; $i < $idx; $i++) {
            $contractno = $this->contractService->generateContractNumber($type);
            $contractno_arr[] = $contractno;
        }
        return response()->json([
            'success' => true,
            'contractno' => $contractno_arr,
        ]);
    }
    /////////////////////////////////////////////////////////////////
}
