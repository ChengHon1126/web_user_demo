<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class OnboardingExport implements FromCollection, WithHeadings
{
    protected $leavingPersons;

    public function __construct($leavingPersons)
    {
        $this->leavingPersons = $leavingPersons;
    }
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        // 轉成 collection 並只取需要的欄位
        return collect($this->leavingPersons)->map(function ($person) {
            return [
                'DeptName' => $person->comDepartment->DeptName ?? '',
                'PostName' => $person->comPost->PostName ?? '',
                'PersonId' => $person->PersonId,
                'PersonName' => $person->comGroupPerson->PersonName ?? '',
                'InductionDate' => $person->InductionDate
                    ? Carbon::createFromFormat('Ymd', $person->InductionDate)->format('Y-m-d')
                    : '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            '部門名稱',
            '職位名稱',
            '人員編號',
            '姓名',
            '到職日期',
        ];
    }
}
