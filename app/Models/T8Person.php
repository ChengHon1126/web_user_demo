<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

/* 
 * //只抓未離職（預設）
 * T8Person::all();
 * 
 * //抓全部（含已離職）
 * T8Person::withoutGlobalScope('active')->get();
*/

class T8Person extends Model
{
    use SoftDeletes;
    protected $table = 't8_person';
    protected $primaryKey = 'person_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'person_id',
        'person_name',
        'dept_id',
        'post_id',
        'induction_date',
        'dimission_date',
        'sex',
        'birthday',
        'married_status',
        'phone',
        'email',
        'is_active',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sex' => 'boolean',
        'married_status' => 'boolean',
    ];

    // 關聯：部門
    public function department(): BelongsTo
    {
        return $this->belongsTo(T8Department::class, 'dept_id', 'dept_id');
    }

    // 關聯：職稱
    public function post(): BelongsTo
    {
        return $this->belongsTo(T8Post::class, 'post_id', 'post_id');
    }

    //自動過濾已離職人員
    /* protected static function booted()
    {
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->whereNull('dimission_date');
        });
    } */
}
