<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SiteSurveyFile extends Model
{
    use SoftDeletes;

    protected $table = 'wipwholestatus_site_survey_files';
    protected $primaryKey = 'id';
    public $timestamps = false; 

    protected $fillable = [
        'wip_id',
        'contract_type',
        'contract_type_name',
        'contract_no',
        'custom',
        'isNewMA',
        'facility_no',
        'warehouse_id',
        'sales_id',
        'draftsman_id',
        'designer_id',
        'marketing_id',
        'track_length',
        'product_info',
        'created_by',
        'created_at',
        'approval_status',
        'approval_requests_id',
    ];

    protected $casts = [
        'isNewMA'       => 'boolean',
        'product_info'  => 'boolean',
        'created_at'    => 'datetime:Y-m-d H:i',
        'deleted_at'    => 'datetime:Y-m-d H:i',
    ];

    public function getMorphClass()
    {
        return static::class;
    }

    //關聯：營業人員
    public function sales()
    {
        return $this->belongsTo(User::class, 'sales_id', 'id');
    }

    //關聯：工勘人員
    public function warehouse()
    {
        return $this->belongsTo(User::class, 'warehouse_id', 'id');
    }

    //關聯：日誌 → 使用者 (建立者)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    
    public function approvalStatus()
    {
        return $this->belongsTo(ApprovalStatus::class, 'approval_status', 'id');
    }

    //關聯：日誌 → 簽核流程
    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_requests_id', 'id');
        /* return $this->hasOne(ApprovalRequest::class, 'model_id', 'id')
            ->where('model_type', '=', self::class); */
    }

    //關聯：合約 → 附件 (多型一對多)
    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable')
            ->where('category', 'attachments');
    }

    //關聯：合約 → 附件 (多型一對多)
    public function attachments2()
    {
        return $this->morphMany(Files::class, 'fileable')
            ->where('category', 'attachments2');
    }
}
