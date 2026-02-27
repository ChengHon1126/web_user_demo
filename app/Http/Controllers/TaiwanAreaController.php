<?php

namespace App\Http\Controllers;

use App\Models\TaiwanCity;
use App\Models\TaiwanRegion;
use Illuminate\Http\Request;

class TaiwanAreaController extends Controller
{
    /**
     * 取得所有縣市
     */
    public function getCities()
    {
        $cities = TaiwanCity::active()->get();

        return response()->json([
            'status' => 'success',
            'data' => $cities,
        ]);
    }

    /**
     * 取得指定縣市的區域
     */
    public function getRegions($cityId)
    {
        $regions = TaiwanRegion::where('city_id', $cityId)
            ->active()
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $regions,
        ]);
    }
}
