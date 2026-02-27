<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalStatus extends Model
{
    protected $table = 'approval_status';
    public $timestamps = false;
    
    //狀態代碼
    public const DRAFT     = 0;
    public const PENDING   = 1;
    public const INPROGRESS= 2;
    public const APPROVED  = 3;
    public const REJECTED  = 4;
    public const BACK      = 5;

}