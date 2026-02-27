<?php

namespace App\Services\utils;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FlowService
{
    /**
     * 建立流程
     */
    public function createFlow($reportId, $currentSigner, $type, $category, $parentId = null)
    {
        try {
            // 生成 form_key
            $formKey = $this->generateFormKey($category, $reportId);
            
            // 這裡可以根據實際需求建立流程記錄
            // 例如：記錄到 flow 和 subflow 表
            
            Log::info('建立流程', [
                'report_id' => $reportId,
                'current_signer' => $currentSigner,
                'type' => $type,
                'category' => $category,
                'form_key' => $formKey
            ]);
            
            return $formKey;
        } catch (\Exception $e) {
            Log::error('建立流程時發生錯誤: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 生成表單鍵值
     */
    private function generateFormKey($category, $reportId)
    {
        $prefix = $this->getCategoryPrefix($category);
        $timestamp = time();
        $random = rand(1000, 9999);
        
        return $prefix . $reportId . $timestamp . $random;
    }

    /**
     * 根據類別獲取前綴
     */
    private function getCategoryPrefix($category)
    {
        $prefixes = [
            'loss' => 'LOSS',
            'renew' => 'RENEW',
            'maintenance' => 'MAINT',
            'contract' => 'CONT'
        ];
        
        return $prefixes[$category] ?? 'FLOW';
    }

    /**
     * 獲取流程狀態
     */
    public function getFlowStatus($formKey)
    {
        try {
            // 這裡可以根據實際的流程表結構來查詢
            // 暫時返回模擬資料
            return [
                'form_key' => $formKey,
                'status' => 'active',
                'current_assigner' => null,
                'created_at' => now()
            ];
        } catch (\Exception $e) {
            Log::error('獲取流程狀態時發生錯誤: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 更新流程狀態
     */
    public function updateFlowStatus($formKey, $status, $currentAssigner = null)
    {
        try {
            // 這裡可以根據實際的流程表結構來更新
            Log::info('更新流程狀態', [
                'form_key' => $formKey,
                'status' => $status,
                'current_assigner' => $currentAssigner
            ]);
            
            return true;
        } catch (\Exception $e) {
            Log::error('更新流程狀態時發生錯誤: ' . $e->getMessage());
            return false;
        }
    }
}


