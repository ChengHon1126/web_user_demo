<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpecialPersonnelBonusRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bonus_version_id',
        'personnel_code',
        'rule_type',
        'bonus_rate',
        'fixed_amount',
        'payment_stage_id',
        'effective_date',
        'expiry_date',
        'remarks',
        'is_active'
    ];

    protected $casts = [
        'bonus_rate' => 'decimal:5',
        'fixed_amount' => 'integer',
        'effective_date' => 'date',
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function bonusVersion()
    {
        return $this->belongsTo(BonusVersion::class);
    }

    public function paymentStage()
    {
        return $this->belongsTo(PaymentStage::class);
    }
}
