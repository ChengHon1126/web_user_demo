<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleJobLog extends Model
{
    use SoftDeletes;

    protected $table = 'schedule_job_logs';

    protected $fillable = [
        'job_key',
        'job_name',
        'status',
        'started_at',
        'finished_at',
        'duration_ms',
        'message',
        'exception',
        'host',
        'created_by',
        'retried',
        'retried_at',
        'updated_by',
        'updated_at',
        'deleted_at',
        'handle_status',
    ];

    protected $casts = [
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
        'retried'     => 'boolean',
        'retried_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];
}
