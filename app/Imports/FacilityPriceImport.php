<?php

namespace App\Imports;

use App\Models\WMS\FacilityPrice;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FacilityPriceImport implements ToCollection
{
    protected $quotationNo;

    public function __construct($quotationNo = null)
    {
        $this->quotationNo = $quotationNo ?: ('Q' . date('ymd'));
    }

    public function collection(Collection $rows)
    {
        $dataToInsert = [];

        foreach ($rows as $key => $row) {
            // 跳過第一行標題
            if ($key == 0) {
                continue;
            }
            
            $kind = $row[0]; // 機種
            $seat = $row[1]; // 人乘
            $base_stop = (int) $row[2]; // 基本停 - Cast to integer
            $min_stop = (int) $row[3]; // 最低停 - Cast to integer
            $max_stop = (int) $row[4]; // 最高停 - Cast to integer
            $lower_stop = (int) $row[5]; // 停數下限 - Cast to integer
            $open = $row[6]; // 開門方式
            $speed = $row[7]; // 速度
            $base_price = (float) $row[8]; // 基本價 - Cast to float
            $step_price = (float) $row[9]; // +-1停價 - Cast to float
            $weight = $row[10] ?? null; // 載重

            // 針對每個停數生成記錄
            for ($s = $min_stop; $s <= $max_stop; $s++) {
                // 根據機種生成規格
                if ($kind == 'MAK100' || $kind == 'MAK200' || $kind === 'MAF100' || $kind === 'MAF200' || $kind === 'MAP100' || $kind === 'MAB100' || $kind === 'MAB200') {
                    if ($kind === 'MAP100' && $speed == 9) {
                        $speed = '09';
                    }
                    if ($kind === 'MAP100' && str_contains($seat, '亞克力')) {
                        $seat = $weight . '-' . $s . '-A';
                    }
                    if ($kind === 'MAP100' && str_contains($seat, '人造皮革')) {
                        $seat = $weight . '-' . $s . '-L';
                    }

                    $spec = $kind . '-' . $weight . '*' . $s . '-' . $open . $speed;
                } elseif ($kind === 'MAQ100' || $kind === 'MAQ200') {
                    $spec = $kind . '-' . $weight . '-' . $s . '-' . $open . $speed . '-' . $seat;
                } else {
                    $spec = $kind . '-' . $seat . '*' . $s . '-' . $open . $speed;
                }

                // 計算價格
                if ($lower_stop > $s) {
                    $price = $base_price + ($lower_stop - $base_stop) * $step_price;
                } else {
                    $price = $base_price + ($s - $base_stop) * $step_price;
                }
                $price = $price * 10000;

                $dataToInsert[] = [
                    'kind' => $kind,
                    'seat' => $seat ?? $weight,
                    'numberofstop' => $s,
                    'speed' => $speed,
                    'model' => $spec,
                    'price' => $price,
                    'price_mi' => $price,
                    'status' => 'Y',
                    'is_free' => 'N',
                    'quotation_no' => $this->quotationNo,
                    'create_dt' => now(),
                ];
            }
        }

        // Batch insert all records in a single transaction
        DB::connection('wms_old')->transaction(function () use ($dataToInsert) {
            // Insert in chunks to avoid memory issues
            foreach (array_chunk($dataToInsert, 500) as $chunk) {
                FacilityPrice::insert($chunk);
            }
        });

        Log::info('FacilityPrice imported', [
            'total_records' => count($dataToInsert),
        ]);
    }
}
