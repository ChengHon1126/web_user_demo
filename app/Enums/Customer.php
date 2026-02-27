<?php

namespace App\Enums;

/**
 * 客戶相關 Enum
 * 
 * //基本使用
 * 
 * use App\Enums\CustomerType;
 * use App\Enums\CustomerStatus;
 * use App\Enums\CustomerSource;
 * use App\Enums\IsRenovation;
 * 
 * echo CustomerType::GENERAL->label();        // 輸出：一般客戶
 * echo CustomerStatus::A->label();          // 輸出：有望簽約(已報價)
 * echo CustomerSource::A->label();          // 輸出：DM
 * echo IsRenovation::Y->label();            // 輸出：汰改
 * 
 * // SQL CASE 轉換
 * echo CustomerType::toSqlCaseWhen('customer_type');  // 輸出 SQL CASE 語句
 * echo CustomerStatus::toSqlCaseWhen('status');
 * echo CustomerSource::toSqlCaseWhen('source');
 * echo IsRenovation::toSqlCaseWhen('is_renovation');
 * 
 **/

/**
 * 客戶類型 Enum
 */
enum CustomerType: int
{
    case GENERAL = 0;  // 一般客戶
    case STRATEGIC = 1; // 戰略客戶
    case VIP = 2; // VIP客戶
    case BAOJIA = 3; // 寶佳

    public function label(): string
    {
        return match ($this) {
            self::GENERAL => '一般客戶',
            self::STRATEGIC => '戰略客戶',
            self::VIP => 'VIP客戶',
            self::BAOJIA => '寶佳',
        };
    }

    /**
     * 轉換為 SQL CASE WHEN 語句
     */
    public static function toSqlCaseWhen(string $columnName = 'customer_type', ?string $alias = null): string
    {
        $alias = $alias ?? $columnName;
        return "CASE {$columnName}
            WHEN 0 THEN '一般客戶'
            WHEN 1 THEN '戰略客戶'
            WHEN 2 THEN 'VIP客戶'
            WHEN 3 THEN '寶佳'
            ELSE '--'
        END AS {$alias}";
    }

    /**
     * 取得所有選項陣列
     */
    public static function toArray(): array
    {
        return [
            self::GENERAL->value => self::GENERAL->label(),
            self::STRATEGIC->value => self::STRATEGIC->label(),
            self::VIP->value => self::VIP->label(),
            self::BAOJIA->value => self::BAOJIA->label(),
        ];
    }

    /**
     * 從標籤取得 Enum
     */
    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $label) {
                return $case;
            }
        }
        return null;
    }
}

/**
 * 客戶狀態 Enum
 */
enum CustomerStatus: string
{
    case A = 'A'; // 有望簽約(已報價)
    case B = 'B'; // 觀望考慮(等待時機報價)
    case C = 'C'; // 在途合約
    case D = 'D'; // 已簽約
    case N = 'N'; // 無望簽約
    case L = 'L'; // 已流失

    public function label(): string
    {
        return match ($this) {
            self::A => '有望簽約(已報價)',
            self::B => '觀望考慮(等待時機報價)',
            self::C => '在途合約',
            self::D => '已簽約',
            self::N => '無望簽約',
            self::L => '已流失',
        };
    }

    /**
     * 轉換為 SQL CASE WHEN 語句
     */
    public static function toSqlCaseWhen(string $columnName = 'status', ?string $alias = null): string
    {
        $alias = $alias ?? $columnName;
        return "CASE {$columnName}
            WHEN 'A' THEN '有望簽約(已報價)'
            WHEN 'B' THEN '觀望考慮(等待時機報價)'
            WHEN 'C' THEN '在途合約'
            WHEN 'D' THEN '已簽約'
            WHEN 'N' THEN '無望簽約'
            WHEN 'L' THEN '已流失'
            ELSE '--'
        END AS {$alias}";
    }

    /**
     * 取得所有選項陣列
     */
    public static function toArray(): array
    {
        return [
            self::A->value => self::A->label(),
            self::B->value => self::B->label(),
            self::C->value => self::C->label(),
            self::D->value => self::D->label(),
            self::N->value => self::N->label(),
            self::L->value => self::L->label(),
        ];
    }

    /**
     * 從標籤取得 Enum
     */
    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $label) {
                return $case;
            }
        }
        return null;
    }
}

/**
 * 客戶來源 Enum
 */
enum CustomerSource: string
{
    case A = 'A'; // DM
    case B = 'B'; // 公司網站
    case C = 'C'; // 網路搜尋
    case D = 'D'; // 朋友介紹
    case E = 'E'; // 自己開發
    case F = 'F'; // 公司分配
    case G = 'G'; // 客戶來電
    case Z = 'Z'; // 其他

    public function label(): string
    {
        return match ($this) {
            self::A => 'DM',
            self::B => '公司網站',
            self::C => '網路搜尋',
            self::D => '朋友介紹',
            self::E => '自己開發',
            self::F => '公司分配',
            self::G => '客戶來電',
            self::Z => '其他',
        };
    }

    /**
     * 轉換為 SQL CASE WHEN 語句
     */
    public static function toSqlCaseWhen(string $columnName = 'source', ?string $alias = null): string
    {
        $alias = $alias ?? $columnName;
        return "CASE {$columnName}
            WHEN 'A' THEN 'DM'
            WHEN 'B' THEN '公司網站'
            WHEN 'C' THEN '網路搜尋'
            WHEN 'D' THEN '朋友介紹'
            WHEN 'E' THEN '自己開發'
            WHEN 'F' THEN '公司分配'
            WHEN 'G' THEN '客戶來電'
            WHEN 'Z' THEN '其他'
            ELSE '--'
        END AS {$alias}";
    }

    /**
     * 取得所有選項陣列
     */
    public static function toArray(): array
    {
        return [
            self::A->value => self::A->label(),
            self::B->value => self::B->label(),
            self::C->value => self::C->label(),
            self::D->value => self::D->label(),
            self::E->value => self::E->label(),
            self::F->value => self::F->label(),
            self::G->value => self::G->label(),
            self::Z->value => self::Z->label(),
        ];
    }

    /**
     * 從標籤取得 Enum
     */
    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $label) {
                return $case;
            }
        }
        return null;
    }
}

/**
 * 是否汰改 Enum
 */
enum IsRenovation: string
{
    case Y = 'Y'; // 汰改
    case N = 'N'; // 新梯

    public function label(): string
    {
        return match ($this) {
            self::Y => '汰改',
            self::N => '新梯',
        };
    }

    /**
     * 轉換為 SQL CASE WHEN 語句
     */
    public static function toSqlCaseWhen(string $columnName = 'is_renovation', ?string $alias = null): string
    {
        $alias = $alias ?? $columnName;
        return "CASE {$columnName}
            WHEN 'Y' THEN '汰改'
            WHEN 'N' THEN '新梯'
            ELSE '--'
        END AS {$alias}";
    }

    /**
     * 取得所有選項陣列
     */
    public static function toArray(): array
    {
        return [
            self::Y->value => self::Y->label(),
            self::N->value => self::N->label(),
        ];
    }

    /**
     * 從標籤取得 Enum
     */
    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $label) {
                return $case;
            }
        }
        return null;
    }
}

/**
 * 客戶相關 Enum 統一入口類別
 * 
 * //使用範例
 * 
 * use App\Enums\Customer;
 * 
 * // 取得 SQL CASE WHEN 語句
 * Customer::typeSqlCase('customer_type');
 * Customer::statusSqlCase('status');
 * Customer::sourceSqlCase('source');
 * Customer::renovationSqlCase('is_renovation');
 * 
 **/
class Customer
{
    /**
     * 取得客戶類型的 SQL CASE WHEN 語句
     */
    public static function typeSqlCase(string $columnName = 'customer_type'): string
    {
        return CustomerType::toSqlCaseWhen($columnName);
    }

    /**
     * 取得客戶狀態的 SQL CASE WHEN 語句
     */
    public static function statusSqlCase(string $columnName = 'status'): string
    {
        return CustomerStatus::toSqlCaseWhen($columnName);
    }

    /**
     * 取得客戶來源的 SQL CASE WHEN 語句
     */
    public static function sourceSqlCase(string $columnName = 'source'): string
    {
        return CustomerSource::toSqlCaseWhen($columnName);
    }

    /**
     * 取得是否汰改的 SQL CASE WHEN 語句
     */
    public static function renovationSqlCase(string $columnName = 'is_renovation'): string
    {
        return IsRenovation::toSqlCaseWhen($columnName);
    }

    /**
     * 取得客戶類型選項陣列
     */
    public static function typeArray(): array
    {
        return CustomerType::toArray();
    }

    /**
     * 取得客戶狀態選項陣列
     */
    public static function statusArray(): array
    {
        return CustomerStatus::toArray();
    }

    /**
     * 取得客戶來源選項陣列
     */
    public static function sourceArray(): array
    {
        return CustomerSource::toArray();
    }

    /**
     * 取得是否汰改選項陣列
     */
    public static function renovationArray(): array
    {
        return IsRenovation::toArray();
    }
}
