<?php

namespace App\Services\Finance;

use App\Models\ReimbursementVendorActionLog;
use App\Models\ReimbursementEmployeeActionLog;
use App\Models\ReimbursementFieldChangeLog;
use Illuminate\Support\Facades\Auth;

class ReimbursementLogService
{
    /**
     * 記錄操作日誌
     *
     * @param string $type 表單類型 (vendor|employee)
     * @param string|int $key 單據編號(廠商:BillNo) 或 ID(員工:rib_id)
     * @param string $action 操作類型
     * @param int $prevState 操作前狀態
     * @param int $newState 操作後狀態
     * @param string|null $note 備註
     */
    public function logAction(
        string $type,
        string|int $key,
        string $action,
        int $prevState,
        int $newState,
        ?string $note = null
    ): void {
        $createdBy = Auth::id();
        if ($type === 'vendor') {
            ReimbursementVendorActionLog::create([
                'bill_no' => $key,
                'action' => $action,
                'prev_state' => $prevState,
                'new_state' => $newState,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        } else {
            ReimbursementEmployeeActionLog::create([
                'rib_id' => $key,
                'action' => $action,
                'prev_state' => $prevState,
                'new_state' => $newState,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        }
    }

    /**
     * 記錄欄位變更
     *
     * @param string $type 表單類型 (vendor|employee)
     * @param string|int $key 關聯主鍵
     * @param int $rowCode 0表示主表, 其他表示明細行號
     * @param array $changes 變更陣列 [欄位名 => ['old' => 舊值, 'new' => 新值]]
     * @param int|null $createdBy 操作人ID
     */
    public function logFieldChanges(
        string $type,
        string|int $key,
        int $rowCode,
        array $changes,
        ?int $createdBy = null
    ): void {
        $createdBy = $createdBy ?? Auth::id();

        foreach ($changes as $field => $values) {
            ReimbursementFieldChangeLog::create([
                'type' => $type,
                'key' => (string) $key,
                'row_code' => $rowCode,
                'field' => $field,
                'old_value' => $values['old'] ?? null,
                'new_value' => $values['new'] ?? null,
                'created_by' => $createdBy,
            ]);
        }
    }

    /**
     * 比對主表變更並記錄
     *
     * @param string $type 表單類型
     * @param string|int $key 關聯主鍵
     * @param array $original 原始資料
     * @param array $updated 更新後資料
     * @param array $trackedFields 要追蹤的欄位陣列
     */
    public function logMainChanges(
        string $type,
        string|int $key,
        array $original,
        array $updated,
        array $trackedFields
    ): void {
        $changes = [];

        foreach ($trackedFields as $field) {
            $oldValue = $original[$field] ?? null;
            $newValue = $updated[$field] ?? null;

            if ($oldValue != $newValue) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        if (!empty($changes)) {
            $this->logFieldChanges($type, $key, 0, $changes);
        }
    }

    /**
     * 記錄明細行變更
     *
     * @param string $type 表單類型
     * @param string|int $key 關聯主鍵
     * @param int $rowCode 明細行號
     * @param array $original 原始資料
     * @param array $updated 更新後資料
     * @param array $trackedFields 要追蹤的欄位陣列
     */
    public function logDetailChanges(
        string $type,
        string|int $key,
        int $rowCode,
        array $original,
        array $updated,
        array $trackedFields
    ): void {
        $changes = [];

        foreach ($trackedFields as $field) {
            $oldValue = $original[$field] ?? null;
            $newValue = $updated[$field] ?? null;

            if ($oldValue != $newValue) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        if (!empty($changes)) {
            $this->logFieldChanges($type, $key, $rowCode, $changes);
        }
    }

    /**
     * 取得操作記錄
     */
    public function getActionLogs(string $type, string|int $key)
    {
        if ($type === 'vendor') {
            return ReimbursementVendorActionLog::where('bill_no', $key)
                ->with('creator:id,name')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return ReimbursementEmployeeActionLog::where('rib_id', $key)
            ->with('creator:id,name')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * 取得欄位變更記錄
     */
    public function getFieldChangeLogs(string $type, string|int $key, ?int $rowCode = null)
    {
        $query = ReimbursementFieldChangeLog::where('type', $type)
            ->where('key', (string) $key)
            ->with('creator:id,name');

        if ($rowCode !== null) {
            $query->where('row_code', $rowCode);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }
}
