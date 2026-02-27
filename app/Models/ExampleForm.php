<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ExampleForm extends Model
{
    use SoftDeletes;

    protected $table = 'example_form';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'contract_no',
        'created_by',
        'created_at',
        'approval_status',
        'approval_requests_id',
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i',
        'deleted_at' => 'datetime:Y-m-d H:i',
    ];

    public function getMorphClass()
    {
        return static::class;
    }

    //關聯：合約 → 明細 (一對多)
    public function details()
    {
        return $this->hasMany(OutsourcingContractDetail::class, 'parent_id', 'id');
    }

    //關聯：日誌 → 使用者 (建立者)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    //關聯：日誌 → 簽核流程
    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_requests_id', 'id');
    }

    //關聯：合約 → 附件 (多型一對多)
    public function attachments()
    {
        return $this->morphMany(Files::class, 'fileable');
    }
}
