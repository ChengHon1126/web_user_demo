<?php

namespace App\Enums;

use App\Models\TaiwanCity;

/**
 * 地區 Enum
 * 
 * //基本使用
 * 
 * use App\Enums\Area;
 * 
 * $area = Area::N;
 * 
 * echo Area::txt('N');           // 輸出：北區
 * echo Area::no('北區');       // 輸出：N
 * echo $area->value;             // 輸出：N
 * echo $area->label();           // 輸出：北區
 * echo $area->description();     // 輸出：台北、新北、基隆
 * $areas = Area::toArray();      // 輸出：['N' => '北區', 'T' => '桃竹區', 'C' => '中區', 'J' => '嘉南區', 'K' => '高屏區', 'Y' => '宜蘭區']
 * $area = Area::fromLabel('北區');       // 回傳 Area::N
 * $area = Area::fromLabel('不存在');     // 回傳 null
 * 
 **/

enum Area: string
{
    case N = 'N';
    case T = 'T';
    case C = 'C';
    case J = 'J';
    case K = 'K';
    case Y = 'Y';

    public function label(): string
    {
        return match ($this) {
            self::N => '北區',
            self::T => '桃竹區',
            self::C => '中區',
            self::J => '嘉南區',
            self::K => '高屏區',
            self::Y => '宜花區',
        };
    }

    public function short(): string
    {
        return match ($this) {
            self::N => '北區',
            self::T => '桃竹',
            self::C => '中區',
            self::J => '嘉南',
            self::K => '高屏',
            self::Y => '宜花',
        };
    }
    /**
     * 各區域對應的 T8 部門前綴
     */
    public function deptPrefixes(): array
    {
        return match ($this) {
            self::N => ['A503', '3113'],  // 北區
            self::T => ['A505', '3123'],  // 桃竹區
            self::C => ['A506', '3133'],  // 中區
            self::J => ['A508'],          // 嘉南區
            self::K => ['A507', '3143'],  // 高屏區
            self::Y => ['A502', '3153'],  // 宜花區
        };
    }
    //用N取得北區
    public static function txt(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }


    public static function txtShort(string $value): string
    {
        return self::tryFrom($value)?->short() ?? $value;
    }

    //用北區取得N
    public static function no(string $label): ?string
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $label) {
                return $case->value;
            }
        }
        return null;
    }

    //用北區取得N
    public static function noShort(string $label): ?string
    {
        foreach (self::cases() as $case) {
            if ($case->short() === $label) {
                return $case->value;
            }
        }
        return null;
    }

    //輸出陣列
    public static function toArray(): array
    {
        $arr = [];
        foreach (self::cases() as $case) {
            $arr[$case->value] = $case->label();
        }
        return $arr;
    }

    //輸出陣列
    public static function toArrayShort(): array
    {
        $arr = [];
        foreach (self::cases() as $case) {
            $arr[$case->value] = $case->short();
        }
        return $arr;
    }

    //SQL CASE WHEN 用於查詢
    public static function toSqlCaseWhen(string $columnName = 'fd_area'): string
    {
        $sql = "CASE {$columnName} ";
        foreach (self::cases() as $case) {
            $sql .= "WHEN '{$case->value}' THEN '{$case->short()}' ";
        }
        $sql .= "ELSE '' END";
        return $sql;
    }

    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $label) {
                return $case;
            }
        }
        return null; //回傳 Area::N
    }

    public static function toName(array $area_no): array
    {
        //['C', 'K'] => ['中區', '高屏區']
        return array_map([self::class, 'txt'], $area_no);
    }

    public static function toNameString(array $area_no): string
    {
        // ['C', 'K'] => '中區,高屏區'
        return implode(',', array_map([self::class, 'txt'], $area_no));
    }

    public static function toKeyValueArray(array $area_codes): array
    {
        // ['N', 'Y'] => ['N' => '北區', 'Y' => '宜花區']
        return array_combine(
            $area_codes,
            array_map([self::class, 'txt'], $area_codes)
        );
    }

    public static function getCityAndDistricts()
    {
        return TaiwanCity::with(
            ['regions' => function ($q) {
                $q->select('city_id', 'code', 'name')->active();
            }]
        )
            ->select('id', 'code', 'name',  'area_no')
            ->active()
            ->get();
    }
    /**
     * 取得所有部門對應關係
     */
    public static function getDeptAreaMapping(): array
    {
        $mapping = [];
        foreach (self::cases() as $area) {
            $mapping[$area->value] = $area->deptPrefixes();
        }
        return $mapping;
    }

    /**
     * 根據部門ID取得區域
     */
    public static function fromDeptId(string $deptId): ?self
    {
        $deptPrefix = substr($deptId, 0, 4);

        foreach (self::cases() as $area) {
            foreach ($area->deptPrefixes() as $prefix) {
                if (str_starts_with($deptPrefix, $prefix)) {
                    return $area;
                }
            }
        }

        return null;
    }

    /**
     * 產生 SQL CASE WHEN 語句 (用於部門轉區域)
     * 
     * @param string $table_name 表格名稱
     * @param string $personIdColumn 人員ID欄位 (預設: CU_PersonId)
     */
    public static function toDeptCaseWhen(string $table_name, string $personIdColumn = 'CU_PersonId'): string
    {
        $cases = [];

        foreach (self::cases() as $area) {
            $conditions = [];

            foreach ($area->deptPrefixes() as $prefix) {
                $conditions[] = "SUBSTRING(comPerson.DeptId, 1, 4) LIKE '{$prefix}%'";
            }

            $conditionStr = implode(' OR ', $conditions);

            $cases[] = "WHEN EXISTS (
                SELECT 1 FROM comPerson 
                WHERE comPerson.PersonId = {$table_name}.{$personIdColumn}
                AND ({$conditionStr})
            ) THEN '{$area->value}'";
        }

        return "CASE\n            " . implode("\n            ", $cases) . "\n            ELSE NULL\n        END";
    }
}
