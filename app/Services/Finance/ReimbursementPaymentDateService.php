<?php
namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ReimbursementPaymentDateService
{
    // 單筆讀取（含 Cache）
    public function getExpectedPaidDate(string $billNo): ?string
    {
        return Cache::remember("t8:expected:{$billNo}", 600, function () use ($billNo) {
            $row = DB::connection('t8_online')
                ->table('apPayInvoiceDetail as D')
                ->leftJoin('apPayRequestBill as M', 'D.BillNo', '=', 'M.BillNo')
                ->where('D.FromBillNo', $billNo)
                ->select('M.BillDate')
                ->first();
            return $row && $row->BillDate ? date('Y-m-d', strtotime($row->BillDate)) : null;
        });
    }

    public function getActualPaidDate(string $billNo): ?string
    {
        return Cache::remember("t8:actual:{$billNo}", 600, function () use ($billNo) {
            $row = DB::connection('t8_online')
                ->table('apPayInvoiceDetail as aPID')
                ->join('apPayRequestBill as aprb', 'aPID.BillNo', '=', 'aprb.BillNo')
                ->join('fudPayingBillDetail as fpbd', 'aprb.BillNo', '=', 'fpbd.FromBillNo')
                ->join('fudPayingBill as fpb', 'fpbd.BillNo', '=', 'fpb.BillNo')
                ->where('aPID.FromBillNo', $billNo)
                ->select('fpb.BillDate')
                ->first();
            return $row && $row->BillDate ? date('Y-m-d', strtotime($row->BillDate)) : null;
        });
    }
    // 員工報銷實際付款日（新增獨立方法）
    public function getEmployeeActualPaidDate(string $billNo): ?string
    {
        return Cache::remember("t8:employee_actual:{$billNo}", 600, function () use ($billNo) {
            $row = DB::connection('t8_online')
                ->table('fudPayingBillDetail as fpbd')
                ->join('fudPayingBill as fpb', 'fpbd.BillNo', '=', 'fpb.BillNo')
                ->where('fpbd.FromBillNo', $billNo)
                ->select('fpb.BillDate')
                ->first();
            return $row && $row->BillDate ? date('Y-m-d', strtotime($row->BillDate)) : null;
        });
    }
    // 批次抓預計付款日
    public function batchExpectedDates(array $billNos): array
    {
        if (empty($billNos)) return [];
        $rows = DB::connection('t8_online')
            ->table('apPayInvoiceDetail as D')
            ->leftJoin('apPayRequestBill as M', 'D.BillNo', '=', 'M.BillNo')
            ->whereIn('D.FromBillNo', $billNos)
            ->select('D.FromBillNo as BillNo', 'M.BillDate')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[$r->BillNo] = $r->BillDate ? date('Y-m-d', strtotime($r->BillDate)) : null;
            Cache::put("t8:expected:{$r->BillNo}", $map[$r->BillNo], 600);
        }
        return $map;
    }

    // 寫回本地（僅變更時更新）
    public function syncExpectedToLocal(string $billNo): void
    {
        $date = $this->getExpectedPaidDate($billNo);
        $dbWMS = DB::connection('wms_old');
        if (!$date) return;
        $current = $dbWMS->table('purchase_apply')->where('BillNo', $billNo)->value('expected_paid_date');
        if ($current !== $date) {
            $dbWMS->table('purchase_apply')->where('BillNo', $billNo)->update([
                'expected_paid_date' => $date,
                'LastOperateTime' => now(),
            ]);
        }
    }

    public function syncActualToLocal(string $billNo): void
    {
        $date = $this->getActualPaidDate($billNo);
        $dbWMS = DB::connection('wms_old');
        if (!$date) return;
        $row = $dbWMS->table('purchase_apply')->where('BillNo', $billNo)->first(['actual_paid_date','paid']);
        if (!$row || $row->actual_paid_date !== $date) {
            $dbWMS->table('purchase_apply')->where('BillNo', $billNo)->update([
                'actual_paid_date' => $date,
                'paid' => 1,
                'LastOperateTime' => now(),
            ]);
        }
    }
    public function syncEmployeeActualToLocal(string $billNo): void
    {
        $date = $this->getEmployeeActualPaidDate($billNo); // 使用相同的實際付款日邏輯
        $dbWMS = DB::connection('wms_old');
        if (!$date) return;

        $row = $dbWMS->table('rib')->where('BillNo', $billNo)->first(['paid_date']);
        if (!$row || $row->paid_date !== $date) {
            $dbWMS->table('rib')->where('BillNo', $billNo)->update([
                'paid_date' => $date,
                'paid' => 1,
                'LastOperateTime' => now(),
            ]);
        }
    }
}
