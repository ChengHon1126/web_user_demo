<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApprovalStep extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'approval_steps';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'flow_id',
        'flow_version',
        'step_slug',
        'step_name',
        'approval_type',
        'sync_area',
        'can_skip',
        'send_api',        
        'api_method',
        'api_url',
        'api_params',
        'api_comment',
        'condition_source',
        'condition_field',
    ];

    protected $casts = [
        'sync_area' => 'boolean',
        'can_skip' => 'boolean',
        'send_api' => 'boolean',
        'api_params' => 'array',
    ];

    public function flow()
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }

    public function roles()
    {
        return $this->hasMany(ApprovalStepRole::class, 'step_id');
    }

    public function assignments()
    {
        return $this->hasMany(ApprovalAssignment::class, 'step_id');
    }
    
    public function getDisplayNameAttribute()
    {
        return "{$this->step_slug}. {$this->step_name}";
    }
}