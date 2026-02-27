<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalFlow extends Model
{
    use SoftDeletes;

    protected $table = 'approval_flows';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'name',
        'slug',
        'current_version',
        //'form_route',
        'form_model',
        'form_controller',
        'form_method',
        'form_param_key',
        'flow_definition',
        'flow_status',
        'published_by',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'published_at',
        'deleted_at',
    ];

    protected $casts = [
        'published_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
        'flow_definition' => 'array',
    ];

    public function steps()
    {
        return $this->hasMany(ApprovalStep::class, 'flow_id')->orderBy('step_number');
    }

    public function histories()
    {
        return $this->hasMany(ApprovalFlowHistory::class, 'approval_flow_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at ? $this->created_at->format('Y-m-d H:i') : null;
    }
}