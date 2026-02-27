<?php
namespace App\Enums;

class QC
{
    //大日程狀態
    public static function check_type(): array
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
}