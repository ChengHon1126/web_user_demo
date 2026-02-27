<?php
/*
    外包承攬合約清單
    @author Zeke
    @date 2025-08-11
*/
namespace App\Http\Controllers\Works;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use App\Actions\Common\Table;
use App\Actions\Common\Bpm;
use App\Actions\Common\OldWms;
use App\Enums\Area;
use App\Exports\TableExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\User;
use App\Models\T8Department;
use App\Models\OutsourcingContract;
use App\Models\OutsourcingContractDetail;
use App\Models\OutsourcingContractDetailReimbursement;
use App\Models\WMS\PurchaseApplyConstructOutsourceDetail;
use App\Models\WMS\PurchaseApply;
use App\Models\WMS\PurchaseApplyDetail;
use App\Models\BPM\EkpConstructOutsourceDetail;
use App\Models\WMS\Wipwholestatus;
use App\Enums\Finance;

class OutsourceController extends Controller implements HasMiddleware{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.6001.view',    only: ['index', 'data']),
            /* new Middleware('permission:menu.6001.create',  only: ['create', 'store']),
            new Middleware('permission:menu.6001.edit',    only: ['edit', 'update']), */
            new Middleware('permission:menu.6001.delete',  only: ['cancel']),
        ];
    }

    //列表
    public function index() 
    {
        return view("partials.table", [
            'title' => '外包承攬合約清單',
            'main' => 'works',
            'sub' => 'outsource',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            //'create' => '新增安裝發包合約',
            'dataType' => ['All'=>'全部', '1'=>'報銷'],
            'date' => true,
            'fixhead' => true,
            'border' => true,
            'strip' => true,
            'hasfoot' => false,
            'lev2' => true, //兩層
            'nsort' => true,
            'data' => [
                'reimburse' => OldWms::get_link_iframe('purchase-apply-construct-outsource-detail-index.php').'&id=',//報銷連結
            ],
        ]);
    }

    //列表資料
    public function data(Request $request) 
    {
        [$start, $end] = Table::getRange($request);
        $type = $request->input('type', 'All');
        $excel = $request->input('excel', 0);
        $user = auth()->user();
        $userArea = $user->areas->pluck('area_no')->toArray();

        $newDataQuery = OutsourcingContract::select(
                'outsourcing_contract.id',
                'outsourcing_contract.outsourcing_contract_no',
                DB::raw("GROUP_CONCAT(d.facility_no ORDER BY d.id SEPARATOR ', ') as facility_nos"),
                'outsourcing_contract.custom',
                DB::raw("GROUP_CONCAT(d.spec ORDER BY d.id SEPARATOR ', ') as spec"),
                DB::raw("GROUP_CONCAT(d.type ORDER BY d.id SEPARATOR ', ') as types"),
                'BizPartnerName',
                'total_with_tax',
                DB::raw("GROUP_CONCAT(d.price_with_tax ORDER BY d.id SEPARATOR ', ') as price_with_tax"),
                DB::raw("CASE total_over_cost
                            WHEN 1 THEN '是'
                            WHEN 0 THEN '否'
                        END AS total_over_cost"),
                'area.area_short as area',
                'c.name as applicant_name',
                DB::raw("DATE_FORMAT(outsourcing_contract.created_at,'%Y-%m-%d') as created_date"),
                DB::raw("DATE_FORMAT(e.completed_at,'%Y-%m-%d') as completed_at"),
                'f.status_name',
                'e.uuid',
            )
            ->leftJoin('outsourcing_contract_details as d', 'd.parent_id', '=', 'outsourcing_contract.id')
            ->leftJoin('area', 'area.area_no', '=', 'outsourcing_contract.area_no')
            ->leftJoin('users as c', 'c.id', '=', 'outsourcing_contract.created_by')
            ->leftJoin('approval_requests as e', 'e.id', '=', 'outsourcing_contract.approval_requests_id')
            ->leftJoin('approval_status as f', 'f.id', '=', 'outsourcing_contract.approval_status')
            ->when(!empty($start), function($query) use ($start) {
                $query->whereDate('outsourcing_contract.created_at', '>=', $start);
            })
            ->when(!empty($end), function($query) use ($end) {
                $query->whereDate('outsourcing_contract.created_at', '<=', $end);
            })
            ->groupBy('outsourcing_contract.id')
            /* ->when($type === '1', function($query) {
                // 報銷條件:狀態為生效且流程已辦結
                $query->where('status', OutsourcingContract::STATUS_APPROVED);
            }) */;
        if ($userArea) {
            $newDataQuery->where(function($query) use ($userArea, $user) {
                $query->whereIn('outsourcing_contract.area_no', $userArea)
                    ->orWhere('outsourcing_contract.created_by', $user->id);
            });
        }
        $newData = $newDataQuery->orderBy('outsourcing_contract.id', 'desc')->get();


        $dbBPM = DB::connection('bpm');
        $dbWMS = DB::connection('wms_old');
        $dataQuery = $dbBPM->table('ekp_construct_outsource_main as a')
                    ->leftJoin('ekp_construct_outsource_detail as k', 'k.fd_parent_id', '=', 'a.fd_id')
                    ->leftJoin(DB::raw("(
                            SELECT DISTINCT fd_id,doc_status,doc_publish_time
                            FROM km_review_main
                            WHERE doc_status IN ('00','10','11','20','30','40')
                            AND fd_template_id IN ('".Bpm::getTemplateId('安裝發包合約')."', '".Bpm::getTemplateId('安裝發包合約2')."')
                        ) as c"), 'a.fd_id', '=', 'c.fd_id')
                    ->leftJoin('sys_org_element as d', 'd.fd_id', '=', 'a.fd_department')
                    ->leftJoin('sys_org_element as e', 'e.fd_id', '=', 'a.fd_applicant')
                    ->select(
                        'a.fd_id',
                        'a.fd_application_no',//申請單號
                        'a.fd_contract_no',//合約號
                        'a.fd_construction_name',//客戶名稱
                        'a.fd_3cee3930e79366_text',//承攬廠商
                        'a.fd_construction_total_fee',//工程承攬總金額(含稅)
                        DB::raw("CASE a.fd_paiChaoChengBen
                            WHEN 'Y' THEN '是'
                            WHEN 'N' THEN '否'
                            ELSE ''
                        END AS fd_paiChaoChengBen"),//是否超過成本
                        DB::raw("CASE a.fd_status
                            WHEN '1' THEN '生效'
                            WHEN '0' THEN '作廢'
                            ELSE ''
                        END AS fd_status"),//狀態
                        DB::raw("CASE c.doc_status
                            WHEN '00' THEN '廢棄'
                            WHEN '10' THEN '草稿'
                            WHEN '11' THEN '駁回'
                            WHEN '20' THEN '簽核中'
                            WHEN '30' THEN '辦結'
                            ELSE ''
                        END AS doc_status"),//流程狀態
                        DB::raw(Area::toSqlCaseWhen('a.fd_area_no') . " AS fd_area"),//案件區域
                        DB::raw("GROUP_CONCAT(k.fd_facility_no ORDER BY k.fd_id SEPARATOR ', ') as fd_facility_no"),//作番號
                        DB::raw("GROUP_CONCAT(k.fd_specification ORDER BY k.fd_id SEPARATOR ', ') as fd_specification"),//規格
                        DB::raw("GROUP_CONCAT(k.fd_all_amount ORDER BY k.fd_id SEPARATOR ', ') as fd_all_amount"),//作番金額
                        /* DB::raw("GROUP_CONCAT(
                            CASE k.fd_outsourcers_type
                                WHEN 'A' THEN '新梯-安裝'
                                WHEN 'B' THEN '新梯-試車'
                                WHEN 'C' THEN '汰改(M1)-試車'
                                WHEN 'D' THEN '汰改(M1+M4)-安裝'
                                WHEN 'E' THEN '汰改(M1+M4)-試車'
                                WHEN 'F' THEN '全汰改(MA)-拆機'
                                WHEN 'G' THEN '全汰改(MA)-裝機'
                                WHEN 'H' THEN '全汰改(MA)-試車'
                                WHEN 'O' THEN '附加工程'
                                ELSE k.fd_outsourcers_type
                            END ORDER BY k.fd_id SEPARATOR ', '
                        ) as fd_outsourcers_type"),//發包種類 */
                        DB::raw("GROUP_CONCAT(
                            CASE k.fd_outsourcers_type
                                WHEN 'A' THEN '安裝'
                                WHEN 'B' THEN '試車'
                                WHEN 'C' THEN '試車'
                                WHEN 'D' THEN '安裝'
                                WHEN 'E' THEN '試車'
                                WHEN 'F' THEN '拆機'
                                WHEN 'G' THEN '裝機'
                                WHEN 'H' THEN '試車'
                                WHEN 'O' THEN '附加工程'
                                ELSE k.fd_outsourcers_type
                            END ORDER BY k.fd_id SEPARATOR ', '
                        ) as fd_outsourcers_type"),//發包種類
                        DB::raw("DATE(c.doc_publish_time) as doc_publish_time"),//通過日期
                        'd.fd_name as fd_department',//申請部門
                        'e.fd_name as fd_applicant',//申請人
                        DB::raw("DATE(a.fd_create_at) as fd_application_date")//申請日期
                    )
                    ->groupBy(
                        'a.fd_id',
                        'a.fd_application_no',
                        'a.fd_contract_no',
                        'a.fd_construction_name',
                        'a.fd_3cee3930e79366_text',
                        'a.fd_construction_total_fee',
                        'a.fd_paiChaoChengBen',
                        'a.fd_status',
                        'c.doc_status',
                        'd.fd_name',
                        'e.fd_name',
                        DB::raw("DATE(a.fd_create_at)")
                    )
                    ->when(!empty($start), function($query) use ($start) {
                        $query->whereRaw('DATE(a.fd_create_at) >= ?', [$start]);
                    })
                    ->when(!empty($end), function($query) use ($end) {
                        $query->whereRaw('DATE(a.fd_create_at) <= ?', [$end]);
                    })
                    ->when($type !== 'All', function ($query) use ($type) {
                        if ($type === '1') {
                            $query->where('a.fd_status', '=', '1');
                            $query->where('c.doc_status', '=', '30');
                        }
                    })
                    ->orderBy('a.fd_id', 'desc');                    
        $deprt_name = $user->getDepartmentName();
        if ($userArea) {
            //如果有區域權限，則只顯示該區域的資料
            $dataQuery->where(function($query) use ($userArea, $user) {
                $query->whereIn('a.fd_area_no', $userArea)
                    ->orWhere('e.fd_no', $user->account_id);
            });
        }
        $data = $dataQuery->get();        

        //查詢作廢資料
        $invalid_data = [];
        if (!empty($data)) {
            $facility_pairs = [];
            foreach ($data as $row) {
                if (!empty($row->fd_facility_no)) {
                    // 處理可能有多個作番號的情況（用逗號分隔）
                    $facility_nos = explode(', ', $row->fd_facility_no);
                    foreach ($facility_nos as $facility_no) {
                        $facility_pairs[] = [
                            'fd_parent_id' => $row->fd_id,
                            'facilityno' => trim($facility_no)
                        ];
                    }
                }
            }

            if (!empty($facility_pairs)) {
                $parent_ids = array_column($facility_pairs, 'fd_parent_id');
                $facility_nos = array_column($facility_pairs, 'facilityno');

                $invalid_results = $dbWMS->table('ekp_construct_outsource_invalid_detail')
                    ->select('fd_parent_id', 'facilityno')
                    ->whereIn('fd_parent_id', $parent_ids)
                    ->whereIn('facilityno', $facility_nos)
                    ->get();

                foreach ($invalid_results as $invalid) {
                    $key = $invalid->fd_parent_id . '_' . $invalid->facilityno;
                    $invalid_data[$key] = true;
                }
            }
        }

        // 將作廢資訊加到每筆資料中，但改為儲存作廢的作番號清單
        foreach ($data as $row) {
            $row->invalid_facilities = [];
            if (!empty($row->fd_facility_no)) {
                $facility_nos = explode(', ', $row->fd_facility_no);
                foreach ($facility_nos as $facility_no) {
                    $key = $row->fd_id . '_' . trim($facility_no);
                    if (isset($invalid_data[$key])) {
                        $row->invalid_facilities[] = trim($facility_no);
                    }
                }
            }
        }

        $oldData = $data->map(function($item) {
            return (object)[
                'outsourcing_contract_no'   => $item->fd_contract_no,
                'facility_nos'              => $item->fd_facility_no,
                'custom'                    => $item->fd_construction_name,
                'spec'                      => $item->fd_specification,
                'types'                     => $item->fd_outsourcers_type,
                'BizPartnerName'            => $item->fd_3cee3930e79366_text,
                'total_with_tax'            => $item->fd_construction_total_fee,
                'price_with_tax'            => $item->fd_all_amount,
                'total_over_cost'           => $item->fd_paiChaoChengBen,
                'area'                      => $item->fd_area,
                'applicant_name'            => $item->fd_applicant,
                'created_date'              => $item->fd_application_date,
                'completed_at'              => $item->doc_publish_time,
                'status_name'               => $item->doc_status,
                'fd_id'                     => $item->fd_id,
                /* 'fd_id' => $contract->id,
                'fd_application_no' => $contract->request_no ?? '',
                'fd_contract_no' => $contract->contract_no,
                'fd_construction_name' => $contract->customer_name,
                'fd_3cee3930e79366_text' => $contract->contractor_name,
                'fd_construction_total_fee' => $contract->total_amount,
                'fd_paiChaoChengBen' => $contract->over_cost ? '是' : '否',
                'fd_status' => $contract->status == OutsourcingContract::STATUS_APPROVED ? '生效' : '作廢',
                'doc_status' => $contract->getStatusLabel(),
                'fd_area' => Area::from($contract->area_no)->label(),
                'fd_facility_no' => $contract->details->pluck('facility_no')->implode(', '),
                'fd_specification' => $contract->details->pluck('specification')->implode(', '),
                'fd_all_amount' => $contract->details->pluck('amount')->implode(', '),
                'fd_outsourcers_type' => $contract->details->pluck('outsource_type_label')->implode(', '),
                'doc_publish_time' => $contract->approved_at?->format('Y-m-d'),
                'fd_department' => $contract->department_name ?? '',
                'fd_applicant' => $contract->applicant_name ?? '',
                'fd_application_date' => $contract->created_at->format('Y-m-d'),
                'invalid_facilities' => [], // 新版資料目前沒有作廢機制
                'is_new_version' => true, // 標記為新版資料 */
            ];
        });
        $data = $newData->concat($oldData);

        if ($excel == 1) {
            $excelData = collect();
            foreach ($data as $row) {
                // 先把子表欄位都拆成陣列
                $facility_nos = explode(', ', $row->facility_nos ?? '');
                $specs = explode(', ', $row->spec ?? '');
                $amounts = explode(', ', $row->price_with_tax ?? '');
                $types = explode(', ', $row->types ?? '');

                // 取最大長度，避免有些欄位數量不一致
                $max = max(
                    count($facility_nos),
                    count($specs),
                    count($amounts),
                    count($types)
                );

                for ($i = 0; $i < $max; $i++) {
                    //ddd($row->outsourcing_contract_no,true,false);
                    $excelData->push([
                        '合約號' => $row->outsourcing_contract_no ,
                        '作番號' => $facility_nos[$i] ?? '',
                        '客戶名稱' => $row->custom ?? '',
                        '規格' => $specs[$i] ?? '',
                        '發包種類' => $types[$i] ?? '',
                        '承攬廠商' => $row->BizPartnerName ?? '',
                        '發包總價(含稅)' => $row->total_with_tax ?? '',
                        '作番總額' => $amounts[$i] ?? '',
                        '是否超過成本' => $row->total_over_cost ?? '',
                        '區域' => $row->area ?? '',
                        '申請人' => $row->applicant_name ?? '',
                        '申請日期' => $row->created_date ?? '',
                        '通過日期' => $row->completed_at ?? '',
                        '單據狀態' => $row->fd_status ?? '',
                        '流程狀態' => $row->status_name ?? '',
                    ]);
                }
            }
            
            $columnWidths = [
                'A' => 15,  // 合約號
                'B' => 20,  // 作番號
                'C' => 25,  // 客戶名稱
                'D' => 30,  // 規格
                'E' => 18,  // 發包種類
                'F' => 20,  // 承攬廠商
                'G' => 15,  // 發包總價(含稅)
                'H' => 15,  // 作番總額
                'I' => 12,  // 是否超過成本
                'J' => 10,  // 區域
                'K' => 12,  // 申請人
                'L' => 12,  // 申請日期
                'M' => 12,  // 通過日期
                'N' => 12,  // 單據狀態
                'O' => 12,  // 流程狀態
            ];

            $title='外包承攬合約清單';
            // 生成檔案名稱
            $filename = $title . '_' . date('Y-m-d_H-i-s') . '.xlsx';
            
            // 返回 Excel 下載
            return Excel::download(new TableExport($excelData, $columnWidths), $filename);
        }
        return response()->json($data);
    }

    //作廢作番號
    public function cancel(Request $request) 
    {
        $fd_parent_id = $request->input('fd_id');
        $facility_no = $request->input('facilityno');

        $dbBPM = DB::connection('bpm');
        $dbWMS = DB::connection('wms_old');

        $exists = $dbWMS->table('ekp_construct_outsource_invalid_detail')
                    ->where('fd_parent_id', $fd_parent_id)
                    ->where('facilityno', $facility_no)
                    ->exists();
        if ($exists) {
            return response()->json(['message' => '該作番號已經作廢'], 400);
        }

        $detail = $dbBPM->table('ekp_construct_outsource_detail')
                ->select('fd_id')
                ->where('fd_parent_id', $fd_parent_id)
                ->where('fd_facility_no', $facility_no)
                ->first();
        if (!$detail) {
            return response()->json(['message' => '找不到對應的作番號記錄'], 400);
        }

        // 取得合約號
        $contract = $dbBPM->table('ekp_construct_outsource_detail as d')
                    ->leftJoin('ekp_construct_outsource_main as m', 'd.fd_parent_id', '=', 'm.fd_id')
                    ->select('m.fd_contract_no')
                    ->where('d.fd_parent_id', $fd_parent_id)
                    ->where('d.fd_facility_no', $facility_no)
                    ->first();

        $contract_no = $contract ? $contract->fd_contract_no : '';

        // 插入作廢記錄
        $dbWMS->table('ekp_construct_outsource_invalid_detail')->insert([
            'fd_id' => $detail->fd_id,
            'fd_parent_id' => $fd_parent_id,
            'contractno' => $contract_no,
            'facilityno' => $facility_no,
            'create_at' => now(),
            'creater' => auth()->user()->account_id,
        ]); 
        return response()->json(['message' => '作廢成功']);
    }

    //報銷(舊版)
    /* public function reimburse($id) 
    {
        return view("partials.iframe", [
            'title' => '安裝發包合約報銷',
            'header' => false,
            'page' => OldWms::get_link_iframe('purchase-apply-construct-outsource-detail-index.php').'&id='.$id,
        ]);
    } */
    
    public function detailOutsource($id)
    {
        //新版
        if(is_numeric($id)) {
            $data = OutsourcingContractDetail::where('parent_id', $id)
                ->get()
                ->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'wip_id' => $detail->wip_id,
                        'facility_no' => $detail->facility_no,
                        'type' => $detail->type,
                        'price_with_tax' => $detail->price_with_tax,
                        'first_payment' => $detail->first_payment,
                        'second_payment' => $detail->second_payment,
                        'third_payment' => $detail->third_payment,
                        'first_payment_amount' => $detail->first_payment_amount,
                        'second_payment_amount' => $detail->second_payment_amount,
                        'third_payment_amount' => $detail->third_payment_amount,
                        'first_reimbursed' => $detail->first_reimbursed_amount,
                        'second_reimbursed' => $detail->second_reimbursed_amount,
                        'third_reimbursed' => $detail->third_reimbursed_amount,
                        'first_remaining' => $detail->first_remaining_amount,
                        'second_remaining' => $detail->second_remaining_amount,
                        'third_remaining' => $detail->third_remaining_amount,
                    ];
                });
        //舊版
        }else{
            $dbBPM = DB::connection('bpm');
            $data = EkpConstructOutsourceDetail::where('fd_parent_id', $id)
                ->get()
                ->map(function ($detail) {
                    return /* (object) */[
                        'id' => $detail->fd_id,
                        'wip_id' => $detail->wip_id,
                        'facility_no' => $detail->fd_facility_no,
                        'type' => match($detail->fd_outsourcers_type) {
                            'A', 'D', 'G' => '安裝',
                            'B', 'C', 'E', 'H' => '試車',
                            'F' => '拆機',
                            'O' => '附加工程',
                        },
                        'price_with_tax' => $detail->fd_all_amount,
                        'first_payment' => $detail->fd_payment_item_ratio,
                        'second_payment' => $detail->fd_second_percent,
                        'third_payment' => $detail->fd_third_percent,
                        'first_payment_amount' => $detail->fd_payment_item_ratio_amount,
                        'second_payment_amount' => $detail->fd_second_amount,
                        'third_payment_amount' => $detail->fd_third_amount,
                        'first_reimbursed' => $detail->first_reimbursed_amount,
                        'second_reimbursed' => $detail->second_reimbursed_amount,
                        'third_reimbursed' => $detail->third_reimbursed_amount,
                        'first_remaining' => $detail->first_remaining_amount,
                        'second_remaining' => $detail->second_remaining_amount,
                        'third_remaining' => $detail->third_remaining_amount,
                    ];
                });
        }
        //要卡QC合格日
        $wipIds = $data->pluck('wip_id')->filter()->toArray();
        $wipData = [];
        
        if (!empty($wipIds)) {
            $wip = Wipwholestatus::select(
                    'wipwholestatus.id',
                    'i.install_end_qc_date',//安裝
                    'wipwholestatus.end_qc_date',//試車
                )
                ->leftJoin('wip_pinzheng_file as i', 'i.wip_id', '=', 'wipwholestatus.id')
                ->whereIn('wipwholestatus.id', $wipIds)
                ->get()
                ->keyBy('id');                
            $wipData = $wip->toArray();
        }
        
        // 將 QC 日期合併到 $data
        $data = $data->map(function ($item) use ($wipData) {
            $wipId = $item['wip_id'];
            $item['install_end_qc_date'] = isset($wipData[$wipId]) ? $wipData[$wipId]['install_end_qc_date'] : null;
            $item['end_qc_date'] = isset($wipData[$wipId]) ? $wipData[$wipId]['end_qc_date'] : null;
            return $item;
        });
        return response()->json($data);
    }

    //報銷明細
    public function reimburseDetail($id) 
    {
        //新版
        if(is_numeric($id)) {
            $rdata = OutsourcingContractDetailReimbursement::select('BillNo','facility_no','price_with_tax','number as num')
                ->leftJoin('outsourcing_contract_details', 'outsourcing_contract_details_reimbursement.outsourcing_contract_detail_id', '=', 'outsourcing_contract_details.id')
                ->where('outsourcing_contract_details.parent_id', $id)->get();//pluck('BillNo');
            $BillNo = $rdata->pluck('BillNo')->unique();
            
        //舊版
        }else{
            $BillNo = PurchaseApplyConstructOutsourceDetail::select('BillNo')
                ->where('fd_parent_id', $id)->pluck('BillNo');
        }

        if(!$BillNo->isEmpty()){
            $data = PurchaseApply::select(
                'purchase_apply.BillNo',
                'purchase_apply.OAmountWithTax',
                'purchase_apply.CreateTime',
                'purchase_apply.CreatorId',
                'purchase_apply.PersonId',
                'purchase_apply.DeptId',
                DB::raw("CASE purchase_apply.CurrentState
                        WHEN '0' THEN '草稿'
                        WHEN '1' THEN '審核中'
                        WHEN '2' THEN '通過'
                        WHEN '3' THEN '作廢'
                        WHEN '5' THEN '退回'
                        ELSE '結案'
                    END AS CurrentState"),
                DB::raw("GROUP_CONCAT(b.RowCode ORDER BY b.RowCode ASC SEPARATOR ', ') as RowCodes"), //作番號
                DB::raw("GROUP_CONCAT(b.CU_MaterialId ORDER BY b.RowCode ASC SEPARATOR ', ') as CU_MaterialId"), //作番號
                DB::raw("GROUP_CONCAT(b.OAmountWithTax ORDER BY b.RowCode ASC SEPARATOR ', ') as OAmountWithTax_d"), //作番號
                DB::raw("GROUP_CONCAT(b.Remark ORDER BY b.RowCode ASC SEPARATOR ', ') as Remark"), //費用說明                
                DB::raw("GROUP_CONCAT(CASE WHEN b.InvoiceNo IS NULL OR b.InvoiceNo = '' THEN '' ELSE b.InvoiceNo END ORDER BY b.RowCode ASC SEPARATOR ', ') as InvoiceNos"), //發票號碼
                DB::raw("GROUP_CONCAT(CASE WHEN b.InvoiceDate IS NULL OR b.InvoiceDate = '' THEN '' ELSE b.InvoiceDate END ORDER BY b.RowCode ASC SEPARATOR ', ') as InvoiceDates"),//發票日期
                //DB::raw("GROUP_CONCAT(b.InvoiceNo ORDER BY b.RowCode ASC SEPARATOR ', ') as InvoiceNos"), //發票號碼
                //DB::raw("GROUP_CONCAT(b.InvoiceDate ORDER BY b.RowCode ASC SEPARATOR ', ') as InvoiceDates"),//發票日期
            )
            ->leftJoin('purchase_apply_detail as b', 'b.BillNo', '=', 'purchase_apply.BillNo')
            ->whereIn('purchase_apply.BillNo', $BillNo)
            ->groupBy(
                'purchase_apply.BillNo', 
                'purchase_apply.OAmountWithTax', 
                'purchase_apply.CreateTime',
                'purchase_apply.CreatorId',
                'purchase_apply.PersonId',
                'purchase_apply.DeptId',
                'purchase_apply.CurrentState')
            ->get();
            $users = User::getAllAcountName();
            $departments = T8Department::pluck('dept_name', 'dept_id')->toArray();
            foreach ($data as $row) {
                $row->DeptName = $departments[$row->DeptId] ?? '';
                $row->ApplicantName = $users[$row->PersonId] ?? '';
                $row->CreatorName = $users[$row->CreatorId] ?? '';
            }
        }else{
            $data = [];
        }
        return response()->json($data);
    }

    //報銷明細編輯
    public function reimburseEdit($BillNo) 
    {
        $dbWMS = DB::connection('wms_old');
        $data = $dbWMS->table('purchase_apply')->where('BillNo', $BillNo)->first();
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
        return view("pages.finance.reimbursement_vendor.editOutsource", [
            'BillNo' => $BillNo,
            'data' => $data,
            'myDeptId' => auth()->user()->person->dept_id,
            'Departments' => T8Department::getActiveDepartmentsWithActivePersons(),
            'Users' => $Users,
        ]);
    }

    public function reimburseUpdate(Request $request) 
    {
        $BillNo = $request->input('BillNo');
        $DeptId = $request->input('DeptId');
        $PersonId = $request->input('PersonId');
        PurchaseApply::where('BillNo', $BillNo)
            ->update([
                'DeptId' => $DeptId,
                'PersonId' => $PersonId,
            ]);
        return response()->json(['success' => true, 'message' => '更新成功']);
    }
    

    //報銷明細編輯
    public function reimburseDetailEdit($BillNo, $RowCode) 
    {
        $data = PurchaseApply::select(
                'purchase_apply.BillNo',
                //'purchase_apply.OAmountWithTax',
                //'purchase_apply.CreateTime',
                //'purchase_apply.CreatorId',
                /* DB::raw("CASE purchase_apply.CurrentState
                        WHEN '0' THEN '草稿'
                        WHEN '1' THEN '審核中'
                        WHEN '2' THEN '通過'
                        WHEN '3' THEN '作廢'
                        WHEN '5' THEN '退回'
                        ELSE '結案'
                    END AS CurrentState"), */
                'b.RowCode', //
                'b.CU_MaterialId', //作番號
                'b.OAmountWithTax', //作番號
                'b.Remark', //費用說明
                'b.InvoiceNo', //發票號碼
                'b.InvoiceDate'//發票日期
            )
            ->leftJoin('purchase_apply_detail as b', function($join) use ($RowCode) {
                $join->on('b.BillNo', '=', 'purchase_apply.BillNo')
                    ->where('b.RowCode', '=', $RowCode);
            })
            ->where('purchase_apply.BillNo', $BillNo)
            ->first();
        $InvoiceId = Finance::InvoiceId();
        return view("pages.finance.reimbursement_vendor.editOutsourceDetail", [
            'isEdit' => true,
            'BillNo' => $BillNo,
            'RowCode' => $RowCode,
            'InvoiceId' => $InvoiceId,
            'data' => $data,
        ]);
    }

    public function reimburseDetailUpdate(Request $request) 
    {
        $BillNo = $request->input('BillNo');
        $RowCode = $request->input('RowCode');
        $InvoiceId = $request->input('InvoiceId');
        $InvoiceDate = $request->input('InvoiceDate');
        $InvoiceNo = $request->input('InvoiceNo');
        $Remark = $request->input('Remark');

        PurchaseApplyDetail::where('BillNo', $BillNo)
            ->where('RowCode', $RowCode)
            ->update([
                'InvoiceId' => $InvoiceId,
                'InvoiceDate' => $InvoiceDate,
                'InvoiceNo' => $InvoiceNo,
                'Remark' => $Remark,
            ]);
        return response()->json(['success' => true, 'message' => '更新成功']);
    }
}