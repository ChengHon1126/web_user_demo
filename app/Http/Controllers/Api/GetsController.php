<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class GetsController extends Controller
{
    //取得所有查詢的作番
    public function facility(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $facilities = $dbWMS->table('wipwholestatus')
            ->select('id', 'facilityno')
            ->where('facilityno', 'like', '%' . $request->q . '%')
            ->where('status', 1)
            ->get();
        return response()->json($facilities);
    }

    public function spec_from_facilityno(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $data = $dbWMS->table('wipwholestatus as a')
            ->select(DB::raw('CONCAT(a.facility_kind,"-", a.numberofpassenger,"-", a.weight,"-", a.numberofstop,"/", a.numberoffloor,"-", a.opentype, a.speed) as spec'))
            ->where('facilityno', '=', $request->q)
            ->where('status', 1)
            ->first();
        return response()->json($data->spec);
    }
    public function facilityno_detail(Request $request)
    {
        $dbWMS = DB::connection('wms_old');
        $data = $dbWMS->table('wipwholestatus as a')
            ->select(
                'a.custom as custom',
                'a.facility_area_no as facility_area_no',
                'a.address as address',
                DB::raw('CONCAT(a.facility_kind,"-", a.numberofpassenger,"-", a.weight,"-", a.numberofstop,"/", a.numberoffloor,"-", a.opentype, a.speed) as spec'),
            )
            ->where('id', '=', $request->q)
            ->where('status', 1)
            ->first();
        return response()->json($data);
    }

    public function get_installandtryruncatchoc(Request $request)
    {
        $facilityno = $request->input('facilityno');
        $id = \App\Models\WMS\Wipwholestatus::where('facilityno', '=', $facilityno)
            ->where('status', 1)
            ->value('id');
        $userMap = \App\Models\InstallDailyTeam::getUserMap($id);
        return response()->json(['data' => $data]);
    }


    public function get_facilityno(Request $request)
    {
        $contractno = $request->input('q');
        $searchFacility = $request->input('searchFacility', 0);
        //ddd($searchFacility);
        $facilitynos = \App\Models\WMS\Wipwholestatus::select('facilityno', 'custom')
            ->where('contractno', '=', $contractno)
            ->where('status', 1)
            ->orderBy('facilityno', 'asc')
            ->get();

        //如果沒找到合約代表搜尋的是作番號
        if ($facilitynos->isEmpty() && $searchFacility==1) {
            //先查他的合約號
            $contractno = \App\Models\WMS\Wipwholestatus::select('contractno')
                ->where('facilityno', '=', $contractno)
                ->where('status', 1)
                ->value('contractno');
            //有這個作番號再查同合約下的所有作番號
            if ($contractno) {
                $facilitynos = \App\Models\WMS\Wipwholestatus::select('facilityno', 'custom')
                    ->where('contractno', '=', $contractno)
                    ->where('status', 1)
                    ->orderBy('facilityno', 'asc')
                    ->get();
            }
        }
        $facilitynoArray = $facilitynos->pluck('facilityno');
        $custom = $facilitynos->first() ? $facilitynos->first()->custom : null;
        return response()->json(['data' => $facilitynoArray, 'contractNo' => $contractno, 'custom' => $custom]);
    }


    public function get_facilityno_t8(Request $request)
    {
        $dbT8 = DB::connection('t8_online');
        $q = $request->input('q');
        $searchFacility = (int)$request->input('searchFacility', 0);

        // 查詢優先順序：income -> detail
        $tables = [
            ['name' => 'salIncomeApplyDetail', 'itemType' => 1, 'source' => 'income'],
            ['name' => 'salSalesOrderDetail',  'itemType' => 0, 'source' => 'detail'],
        ];

        $facilitynos = collect();
        $contractno = null;
        $usedSource = null;

        // 共用: 依合約(ProjectId)查所有作番
        $fetchFacilitiesByProject = function($table, $itemType, $projectId) use ($dbT8) {
            return $dbT8->table($table . ' as a')
                ->leftJoin('comProject as b', 'b.ProjectId', '=', 'a.ProjectId')
                ->select('a.CU_MaterialId', 'b.ProjectName')
                ->where('a.ProjectId', $projectId)
                ->where('a.ItemType', $itemType)
                ->distinct()
                ->orderBy('a.CU_MaterialId', 'asc')
                ->get();
        };

        // 共用: 依作番回推合約
        $fetchContractsByFacilityNo = function($table, $itemType, $facilityNo) use ($dbT8) {
            return $dbT8->table($table . ' as a')
                ->leftJoin('comProject as b', 'b.ProjectId', '=', 'a.ProjectId')
                ->select('a.BillNo', 'b.ProjectName', 'a.ProjectId')
                ->where('a.CU_MaterialId', $facilityNo)
                ->where('a.ItemType', $itemType)
                ->orderBy('a.BillNo', 'desc')
                ->get()
                ->keyBy('BillNo')
                ->map(function ($row) {
                    return (object)[
                        'ProjectName' => $row->ProjectName,
                        'ProjectId' => $row->ProjectId,
                    ];
                });
        };

        foreach ($tables as $t) {
            // 1. 直接視為合約號
            $tempFacilities = $fetchFacilitiesByProject($t['name'], $t['itemType'], $q);

            if ($tempFacilities->isNotEmpty()) {
                $facilitynos = $tempFacilities;
                $contractno = $q;
                $usedSource = $t['source'];
                break;
            }

            // 2. 合約沒找到且允許用作番回推
            if ($searchFacility === 1) {
                $contractCandidates = $fetchContractsByFacilityNo($t['name'], $t['itemType'], $q);

                if ($contractCandidates->isNotEmpty()) {
                    // 原始邏輯: 取第一筆（不處理多合約）
                    $contractno = $contractCandidates->first()->ProjectId;
                    $facilitynos = $fetchFacilitiesByProject($t['name'], $t['itemType'], $contractno);
                    $usedSource = $t['source'];
                    break;
                }
            }
            // 若此表失敗則進入下一表
        }

        $facilitynoArray = $facilitynos->pluck('CU_MaterialId');
        $custom = $facilitynos->first() ? $facilitynos->first()->ProjectName : null;

        return response()->json([
            'data' => $facilitynoArray,
            'contractNo' => $contractno,
            'custom' => $custom,
            'isMulti' => false,
            'source' => $usedSource,
        ]);
    }
    /**
     * 取得供應商資訊
     */
    public function get_biz_partner(Request $request)
    {
        $dbT8 = DB::connection('t8_online');
        $bizPartnerId = $request->input('biz_partner_id');

        if (!$bizPartnerId) {
            return response()->json(null);
        }

        $partner = $dbT8->table('comBusinessPartner')
            ->join('comSupplier', 'comBusinessPartner.BizPartnerId', '=', 'comSupplier.BizPartnerId')
            ->select('comBusinessPartner.BizPartnerId', 'comBusinessPartner.BizPartnerName')
            ->where('comBusinessPartner.BizPartnerId', $bizPartnerId)
            ->first();

        if (!$partner) {
            return response()->json(null);
        }

        return response()->json([
            'exists' => true,
            'vendor_id' => $partner->BizPartnerId,
            'vendor_name' => $partner->BizPartnerName
        ]);
    }
}
