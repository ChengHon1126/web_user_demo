<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attachment extends Model
{
    use SoftDeletes;

    protected $table = 'attachments';

    protected $fillable = [
        'title',
        'is_pinned',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];
    // 關聯：建立者
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // 關聯：更新者
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // 關聯：刪除者
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
    public function scopePinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true);
    }
}
