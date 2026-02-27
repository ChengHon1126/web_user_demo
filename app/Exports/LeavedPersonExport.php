<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LeavedPersonExport implements FromCollection, WithHeadings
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
                'DeptName' => $person->comPerson->comDepartment->DeptName ?? '',
                'PostName' => $person->comPerson->comPost->PostName ?? '',
                'PersonId' => $person->PersonId,
                'PersonName' => $person->comPerson->comGroupPerson->PersonName ?? '',
                'BillDate' => $person->BillDate
                    ? Carbon::createFromFormat('Ymd', $person->BillDate)->format('Y-m-d')
                    : '',
                'ExchangeHour' => $person->ExchangeHour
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
            '請假日期',
            '請假時數'
        ];
    }
}
