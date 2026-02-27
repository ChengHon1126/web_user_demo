<?php

namespace App\Services\Schedule;

use App\Models\ScheduleJobLog;
use Throwable;

class ScheduleLogger
{
    protected ScheduleJobLog $log;

    public function start(string $jobKey, string $jobName): ScheduleJobLog
    {
        return $this->log = ScheduleJobLog::create([
            'job_key'    => $jobKey,
            'job_name'   => $jobName,
            'status'     => 'running',
            'started_at' => now(),
            'host'       => gethostname(),
            'created_by' => 'system',
        ]);
    }

    public function success(string $message = null): void
    {
        $this->finish('success', $message);
    }

    public function failed(Throwable $e): void
    {
        $this->finish('failed', $e->getMessage(), $e);
    }

    protected function finish(string $status, ?string $message = null, Throwable $e = null): void
    {
        $end = now();

        $this->log->update([
            'status'      => $status,
            'finished_at' => $end,
            'duration_ms' => $end->diffInMilliseconds($this->log->started_at),
            'message'     => $message,
            'exception'   => $e ? (string) $e : null,
        ]);
    }
}
