<?php

namespace App\Exports;

use App\Models\DepartmentBudget;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Illuminate\Contracts\Queue\ShouldQueue;

class DepartmentBudgetExport implements WithMultipleSheets, ShouldQueue
{
    protected $filters;

    public function __construct($filters)
    {
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        // 根據篩選條件取得符合的部門清單
        $query = DepartmentBudget::query();

        if (!empty($this->filters['year'])) {
            $query->where('year', $this->filters['year']);
        }

        // 群組成每個部門一個 sheet
        $departments = $query->select('t8_department_id')
            ->distinct()
            ->pluck('t8_department_id');

        $sheets = [];
        foreach ($departments as $deptId) {
            $sheets[] = new SingleDepartmentSheetExport($deptId, $this->filters);
        }

        return $sheets;
    }
}
