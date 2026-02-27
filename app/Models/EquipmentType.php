<?php

namespace App\Models;

use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentType extends Model
{
    use SoftDeletes, HasAuditFields;

    protected $fillable = [
        'code',
        'name',
        'category',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * 類別代碼前綴對應表
     */
    public const CATEGORY_PREFIX_MAP = [
        'computer' => 'PC',    // 電腦設備
        'peripheral' => 'PR',  // 周邊設備
        'mobile' => 'MB',      // 行動裝置
        'network' => 'NW',     // 網路設備
        'server' => 'SV',      // 伺服器設備
        'storage' => 'ST',     // 儲存設備
        'other' => 'OT',       // 其他設備
    ];

    /**
     * 類別中文名稱對應表
     */
    public const CATEGORY_LABELS = [
        'computer' => '電腦設備',
        'peripheral' => '周邊設備',
        'mobile' => '行動裝置',
        'network' => '網路設備',
        'server' => '伺服器設備',
        'storage' => '儲存設備',
        'other' => '其他設備',
    ];
    /**
     * 總務編號設備類型代碼對應表
     * 根據設備類型名稱關鍵字判斷
     */
    public const GENERAL_NO_TYPE_MAP = [
        '桌機' => '01',
        '桌上型' => '01',
        'Desktop' => '01',
        '筆電' => '02',
        '筆記型' => '02',
        'Laptop' => '02',
        'Notebook' => '02',
        '手機' => '03',
        '行動電話' => '03',
        'Mobile' => '03',
        'Phone' => '03',
        '視訊' => '06',
        'Video' => '06',
        '螢幕' => '07',
        '顯示器' => '07',
        'Monitor' => '07',
        'Display' => '07',
    ];
    /**
     * 總務編號設備類型代碼對應表
     * 根據設備類型名稱關鍵字判斷
     */
    public const IT_NO_TYPE_MAP = [
        '桌機' => 'PC',
        '桌上型' => 'PC',
        'Desktop' => 'PC',
        '筆電' => 'NB',
        '筆記型' => 'NB',
        'Laptop' => 'NB',
        'Notebook' => 'NB',
        '螢幕' => 'LCD',
        '顯示器' => 'LCD',
        'Monitor' => 'LCD',
        'Display' => 'LCD',
    ];

    /**
     * 取得類別前綴
     */
    public static function getCategoryPrefix(string $category): ?string
    {
        return self::CATEGORY_PREFIX_MAP[$category] ?? null;
    }

    /**
     * 取得類別中文名稱
     */
    public static function getCategoryLabel(string $category): ?string
    {
        return self::CATEGORY_LABELS[$category] ?? null;
    }

    /**
     * 根據設備類型名稱取得總務編號設備代碼
     */
    public function getGeneralNoTypeCode(): string
    {
        foreach (self::GENERAL_NO_TYPE_MAP as $keyword => $code) {
            if (str_contains($this->name, $keyword)) {
                return $code;
            }
        }
        return '09'; // 預設其他
    }

    /**
     * 根據設備類型名稱取得資訊編號設備代碼
     * 優先匹配關鍵字，找不到則使用設備類別編號前兩碼
     */
    public function getItNoTypeCode(): string
    {
        foreach (self::IT_NO_TYPE_MAP as $keyword => $code) {
            if (str_contains($this->name, $keyword)) {
                return $code;
            }
        }
        // 預設使用設備類別編號的前兩碼
        return substr($this->code, 0, 2);
    }

    /**
     * 取得總務編號前綴 (HC 或 HW)
     */
    public function getGeneralNoPrefix(): string
    {
        return $this->category === 'other' ? 'HW' : 'HC';
    }

    /**
     * 取得所有類別選項 (用於下拉選單)
     */
    public static function getCategoryOptions(): array
    {
        return collect(self::CATEGORY_PREFIX_MAP)->map(function ($prefix, $category) {
            return [
                'value' => $category,
                'label' => self::getCategoryLabel($category),
                'prefix' => $prefix,
            ];
        })->values()->toArray();
    }

    /**
     * 產生下一個可用代碼
     */
    public static function generateNextCode(string $category): ?string
    {
        $prefix = self::getCategoryPrefix($category);

        if (!$prefix) {
            return null;
        }

        // 查詢該前綴最大的流水號
        $lastCode = self::withTrashed()
            ->where('code', 'like', "{$prefix}%")
            ->orderByRaw("CAST(SUBSTRING(code, 3) AS UNSIGNED) DESC")
            ->value('code');

        if (!$lastCode) {
            return "{$prefix}01";
        }

        // 取得數字部分並加1
        $number = (int)substr($lastCode, 2);
        $nextNumber = $number + 1;

        return sprintf('%s%02d', $prefix, $nextNumber);
    }

    /**
     * Scope: 啟用的類型
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * 關聯: 設備
     */
    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /**
     * 關聯: 建立者
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 關聯: 更新者
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * 關聯: 刪除者
     */
    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
