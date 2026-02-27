<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApprovalFlowHistory extends Model
{
    use HasFactory;

    protected $table = 'approval_flow_histories';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'approval_flow_id',
        'version',
        'name',
        'form_model',
        'form_controller',
        'form_method',
        'form_param_key',
        'flow_definition',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime:Y-m-d H:i',
        'flow_definition' => 'array',
    ];

    public function flow()
    {
        return $this->belongsTo(ApprovalFlow::class, 'approval_flow_id');
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}