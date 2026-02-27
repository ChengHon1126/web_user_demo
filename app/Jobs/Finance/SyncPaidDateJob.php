<?php
namespace App\Jobs\Finance;

use App\Services\Finance\ReimbursementPaymentDateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class SyncPaidDateJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $billNo,
        public string $type = 'vendor' // 'vendor' 或 'employee'
    ) {}

    public function handle(ReimbursementPaymentDateService $svc): void
    {
        if ($this->type === 'employee') {
            // 員工報銷只同步實際付款日
            $svc->syncEmployeeActualToLocal($this->billNo);
        } else {
            // 廠商報銷同步預期與實際付款日
            $svc->syncActualToLocal($this->billNo);
            $svc->syncExpectedToLocal($this->billNo);
        }
    }
}
