<?php

namespace App\Services\CollectionAttempts;

class DataSourceFactory
{
    public static function create(string $type): DataSourceInterface
    {
        return match ($type) {
            'new' => new NewDataSource(),
            'mod' => new ModDataSource(),
            'maint' => new MaintDataSource(),
            'repair' => new RepairDataSource(),
            default => throw new \InvalidArgumentException("Unsupported data type: $type")
        };
    }
}
