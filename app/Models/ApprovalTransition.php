<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\ApprovalStep;

class ApprovalTransition extends Model
{
    use SoftDeletes;

    protected $table = 'approval_transitions';

    protected $fillable = [
        'flow_id',
        'flow_version',
        'from_step_id',
        'to_step_id',
        //'condition_source',
        //'condition_field',
        'condition_operator',
        'condition_value',
        'condition_name',
    ];

    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }

    /**
     * 來源步驟
     */
    public function fromStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'from_step_id');
    }

    /**
     * 目標步驟
     */
    public function toStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'to_step_id');
    }


    public static function findTransition($flowId, $flowVersion, $fromStepId)
    {
        return self::where('flow_id', $flowId)
            ->where('flow_version', $flowVersion)
            ->where('from_step_id', $fromStepId)
            ->first();
    }

    
    public static function findNextStep($flowId, $flowVersion, $fromStepId)
    {
        $transition = self::where('flow_id', $flowId)
            ->where('flow_version', $flowVersion)
            ->where('from_step_id', $fromStepId)
            ->first();
        return $transition ? ApprovalStep::find($transition->to_step_id) : null;
    }
}