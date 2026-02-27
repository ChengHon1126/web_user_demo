<?php
namespace App\Enums;

class WipwholeEnum
{
    //大日程狀態
    public static function type(): array
    {
        return [
            "All" => "全部資料",
            "A"   => "營業確認中",
            "I"   => "營業主管確認中",
            "B"   => "設計確認中",
            "C"   => "設計主管確認中",
            "G"   => "工勘確認中",
            "DH"  => "業務確認中",
            "Z"   => "已結案",
        ];
    }

    //電梯狀態
    public static function elevatorStatus($key = false)
    {
        $arr = [
            "1"   => "缺工_安裝",
            "2"   => "缺工_試車",
            "3"   => "缺料",
            "4"   => "不具備施工條件",
            "5"   => "業主因素",
            "6"   => "安裝中",
            "7"   => "試車中",
            "8"   => "已安畢,未QC",
            "9"   => "已試畢,未QC",
            "10"  => "已QC,未交車",
            "11"  => "已QC,未官檢",
            "12"  => "其他(詳備註)",
        ];
        return $key !== false ? ($arr[$key] ?? null) : $arr;
    }

    //電梯狀態(舊)
    /* public static function siteConfirmation(): array
    {
        return [
            "缺工_安裝",
            "缺工_試車",
            "缺料",
            "不具備施工條件",
            "業務原因",
            "業主原因",
            "安裝中",
            "試車中",
            "試車完,未QC",
            "已QC, 未合格",
            "已QC合格, 待全部作番完工後一次送官檢",
            "已QC合格, 缺營業提供官檢資料",
            "已QC,待官檢",
            "已送官檢, 待合格函",
            "已QC合格, 預計可移交",
            "未QC, 但預計移交",
            "現場缺電, 無法移交",
            "寶佳提前出貨",
            "其他",
        ];
    } */
    
    //工勘狀態
    public static function siteStatus($type, $key = false)
    {
        $arr = [];
        if($type=='A'){
            //新梯
            $arr = [
                "A" => "未動工",
                "B" => "停工",
                "C" => "已退購",
                "D" => "已達出貨條件,未出貨",
                "E" => "已出貨",
                "F" => "PIT施工",
                "G" => "地下室施工",
                "H" => "RF施工",
                "I" => "TOP施工",
            ];
            foreach (range(1, 50) as $f) {
                $arr["{$f}F"] = "{$f}F施工";
            }
        }else if($type=='B'){
            //汰改
            $arr = [
                "1" => "工勘資料未確認(圖面、尺寸) ",
                "2" => "工勘資料已確認 (圖面、尺寸)",
                "3" => "無工勘需求",
            ];  
        }
        return $key !== false ? ($arr[$key] ?? null) : $arr;
    }

    //工勘狀態(舊)
    public static function siteSurveyStatus($type)
    {
        if($type=='A'){
            //新梯
            $arr = [
                "1" => "未確認",//''
                "0" => "已確認",//''
                "2" => "無工勘需求",//''
                "A" => "未動工",//A
                "B" => "地下室施工",//G
                "C" => "打樁",//F
                "D" => "地基",//F
                "E" => "挖土",//F
                "G" => "機房",//I
                "H" => "機械式淨高",//I
                "M" => "樓中樓",//''
                "OH" => "最高層(頂樓高度)",//I
                "P" => "PIT(機坑深度)",//F
                "R" => "R 樓",//H
                "S" => "停工",//B
                "T" => "TOP",//I
                "TC" => "頂部間隙",//''
                "TS" => "行程",//''
                "TH" => "全高", //''
                "Y" => "已搭、已出",//''
                "YB" => "退購結案",//C
                "YF" => "既有建物",//''
                "YN" => "已搭、未出",//D
            ];
            foreach (range(1, 80) as $f) {
                $arr["{$f}F"] = "{$f}F";
            }
            return $arr;
        }else if($type=='B'){
            //汰改
            $arr1 = [
                "1" => "未確認",
                "0" => "已確認",
                "2" => "無工勘需求",
                "T1" => "乘場按鈕相關尺寸（有無出線孔、底盒尺寸）",
                "T2" => "車廂相關尺寸（車廂操作盤、殘障盤）",
                "T3" => "RG尺寸及導軌背至牆面尺寸",
                "T4" => "機房各器具相關尺寸"
            ];
            //增建
            $arr2 = [
                "1" => "未確認",
                "0" => "已確認",
                "2" => "無工勘需求",
                "A" => "未動工",
                "B" => "地下室施工",
                "C" => "打樁",
                "D" => "地基",
                "E" => "挖土",
                "G" => "機房",
                "H" => "機械式淨高",
                "M" => "樓中樓",
                "OH" => "最高層(頂樓高度)",
                "P" => "PIT(機坑深度)",
                "R" => "R 樓",
                "S" => "停工",
                "T" => "TOP",
                "TC" => "頂部間隙",
                "TS" => "行程",
                "TH" => "全高",
                "Y" => "已搭、已出",
                "YB" => "退購結案",
                "YF" => "既有建物",
                "YN" => "已搭、未出",
                "T1" => "乘場按鈕相關尺寸（有無出線孔、底盒尺寸）",
                "T2" => "車廂相關尺寸（車廂操作盤、殘障盤）",
                "T3" => "RG尺寸及導軌背至牆面尺寸",
                "T4" => "機房各器具相關尺寸"
            ];            
            foreach (range(1, 50) as $f) {
                $arr2["{$f}F"] = "{$f}F";
            }
            return [
                0 => $arr1,
                1 => $arr2
            ];            
        }
    }
   
    //
    public static function getSiteSurveyStatus($key){
        $arr = [
            "1" => "未確認",
            "0" => "已確認",
            "2" => "無工勘需求",
            "A" => "未動工",
            "B" => "地下室施工",
            "C" => "打樁",
            "D" => "地基",
            "E" => "挖土",
            "G" => "機房",
            "H" => "機械式淨高",
            "M" => "樓中樓",
            "OH" => "最高層(頂樓高度)",
            "P" => "PIT(機坑深度)",
            "R" => "R 樓",
            "S" => "停工",
            "T" => "TOP",
            "TC" => "頂部間隙",
            "TS" => "行程",
            "TH" => "全高",
            "Y" => "已搭、已出",
            "YB" => "退購結案",
            "YF" => "既有建物",
            "YN" => "已搭、未出",
            "T1" => "乘場按鈕相關尺寸（有無出線孔、底盒尺寸）",
            "T2" => "車廂相關尺寸（車廂操作盤、殘障盤）",
            "T3" => "RG尺寸及導軌背至牆面尺寸",
            "T4" => "機房各器具相關尺寸"
        ];
        foreach (range(1, 50) as $f) {
            $arr["{$f}F"] = "{$f}F";
        }

        // 檢查是否為 JSON 格式的陣列字串
        if (is_string($key) && str_starts_with($key, '[') && str_ends_with($key, ']')) {
            $decoded = json_decode($key, true);
            if (is_array($decoded)) {
                return implode('、', array_map(fn($k) => $arr[$k] ?? $k, $decoded));
            }
        }

        return $arr[$key] ?? $key;
    }




    
    //官檢資料是否正確
    public static function getRightOrWrong($key): string
    {
        $arr = [
            "" => "",
            "1"   => "正確",
            "2"   => "不正確",
        ];
        return $arr[$key] ?? $key;
    }


    public static function getDoingOrNot($key): string
    {
        $arr = [
            "" => "",
            "0"   => "已完成",
            "1"   => "進行中",
            "2"   => "無需求",
        ];
        return $arr[$key] ?? $key;
    }

    //實際到貨日(到彰濱廠日)
    public static function arrivalDateVerify($key): string
    {
        $arr = [
            "" => "",
            "A"   => "A:皆到貨",
            "B"   => "B:皆欠件",
            "C"   => "C:普來特富欠件",
            "D"   => "D:台灣欠件",
        ];
        return $arr[$key] ?? $key;
    }
    
    //工收狀態
    public static function facilityTransferType($key): string
    {
        $arr = [
            "" => "",
            "O"   => "官檢",
            "T"   => "移交",
            "S"   => "保管",
        ];
        return $arr[$key] ?? $key;
    }


    //貨物類型
    public static function goodsType($key): string
    {
        $arr = [
            "" => "",
            "A"   => "A:全級發貨",
            "B"   => "B:欠件發貨",
            "C"   => "C:無發貨需求",
        ];
        return $arr[$key] ?? $key;
    }
    

}