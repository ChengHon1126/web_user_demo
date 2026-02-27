<?php

namespace App\Actions\Common;

use Illuminate\Support\Facades\DB;

class Table
{
    //取得Table查詢範圍
    public static function getRange($request)
    {
        $start = $request->input('start');
        $end = $request->input('end');
        $month = $request->input('month');
        $year = $request->input('year');
        $over = $request->input('over');
        if ($year) {
            $start = "$year-01-01";
            $end = "$year-12-31";
        } elseif ($month) {
            [$year, $mon] = explode('-', $month);
            $start = "$year-$mon-01";
            $end = date("Y-m-t", strtotime($start));
        }
        if ($over) {
            $end = date('Y-m-d', strtotime("-{$over} days"));
            $start = null; // 或根據需求設定
        }
        return [$start, $end];
    }


    // $prefix = 'SI'、'PO'等單據前綴，$table = Model類別，$field = 編號欄位名稱
    // 例如：Table::getNewNo('PO', purchaseOrders::class, 'po_no')

    public function getNewNo($prefix, $table, $field)
    {
        $new_no = DB::transaction(function () use ($table, $field, $prefix) {
            // 今天的日期格式
            $dateStr = date('Ymd');
            $pattern = $prefix . $dateStr . '%';

            // 正確取得表格名稱
            $tableName = (new $table)->getTable();
            // 查詢今天最大的編號（使用 like 更精確）
            $latest = DB::table($tableName)
                ->where($field, 'like', $pattern)
                ->lockForUpdate()
                ->orderBy($field, 'desc')
                ->value($field);
            // 計算下一個流水號
            if ($latest) {
                $prefixLen = strlen($prefix . $dateStr);
                $currentNum = (int) substr($latest, $prefixLen);
                $next = $currentNum + 1;
            } else {
                $next = 1;
            }

            // 產生新編號：前綴 + 日期 + 4位流水號
            return $prefix . $dateStr . sprintf('%04d', $next);
        });

        return $new_no;
    }
}
