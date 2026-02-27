<?php

namespace App\Services\CollectionAttempts;

interface DataSourceInterface
{
    /**
     * 取得主要資料查詢
     */
    public function getMainQuery($dbWMS, $permissions);

    /**
     * 取得詳細資料查詢（用於匯出）
     */
    public function getDetailQuery($dbWMS, $permissions, $overTimes = 0);
}
