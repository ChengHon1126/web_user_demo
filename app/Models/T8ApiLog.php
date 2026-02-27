<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class T8ApiLog extends Model
{
    protected $table = 't8_api_logs';
    public $timestamps = false;

    protected $fillable = [
        'route',
        'body',
        'status',
        'message',
        'user_id',
        'created_at',
    ];

    protected $casts = [
        'body' => 'array',
        'message' => 'array',
    ];
    public function user() {
        return $this->belongsTo(User::class);
    }
}
