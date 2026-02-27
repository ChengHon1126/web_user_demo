<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountingSubject extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'accounting_subjects';

    protected $fillable = [
        'code',
        'name',
        'created_by',
        'updated_by'
    ];

    public function departmentBudgets()
    {
        return $this->hasMany(DepartmentBudget::class, 'accounting_subject_id');
    }
}
