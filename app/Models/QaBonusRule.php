<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class QaBonusRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bonus_version_id',
        'bonus_amount',
        'deduction_method',
        'deduction_rule',
        'is_active'
    ];

    protected $casts = [
        'bonus_amount' => 'integer',
        'is_active' => 'boolean',
    ];

    public function bonusVersion()
    {
        return $this->belongsTo(BonusVersion::class);
    }
}
