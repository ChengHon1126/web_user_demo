<?php

namespace App\Jobs;

use App\Mail\SendErrorJobMail;
use App\Models\ContractMaintainSignedBack;
use App\Models\Flow;
use App\Models\Subflow;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContractExpireSendSignedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $backoff = 3; //碰到異常等多少秒重新執行

    public $contract_id;
    public $form_key;
    public $current_assigner;
    public $flow_id;
    public function __construct($contract_id, $form_key, $current_assigner, $flow_id)
    {
        $this->contract_id = $contract_id;
        $this->form_key = $form_key;
        $this->current_assigner = $current_assigner;
        $this->flow_id = $flow_id;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $contract_id = $this->contract_id;
        $form_key = $this->form_key;
        $current_assigner = $this->current_assigner;
        $flow_id = $this->flow_id;
        try {
            DB::transaction(function () use ($form_key, $current_assigner, $contract_id, $flow_id) {
                Flow::create([
                    'form_key' => $form_key,
                    'system_id' => 'rcm',
                    'flow_id' => $flow_id,
                    'flow_code' => 'A',
                    'form_id' => $contract_id,
                ]);
                Subflow::create([
                    'form_key' => $form_key,
                    'seq' => 1,
                    'current_assigner' => $current_assigner,
                ]);
                // $contract = ContractMaintainSignedBack::find($this->contract_id);
                // $contract->form_key = $form_key;
                // $contract->save();
            }, 3);
        } catch (\Exception $e) {
            Log::error('儲存失敗: ' . $e->getMessage());
            throw $e;
        }
    }
    public function failed(?Throwable $exception): void
    {
        Mail::to('lkmd555@masada.com.tw')->send(new SendErrorJobMail());
    }

    public function middleware(): array
    {
        return [new WithoutOverlapping($this->contract_id, $this->form_key, $this->current_assigner)];
    }
}
