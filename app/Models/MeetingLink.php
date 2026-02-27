<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MeetingLink extends Model
{
    use SoftDeletes;

    protected $table = 'meeting_links';

    protected $fillable = [
        'meeting_name',
        'meeting_link',
        'meeting_type',
        'weekday',
        'created_by',
        'remark',
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
    ];

    // 關聯建立者
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

}