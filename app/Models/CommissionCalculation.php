<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionCalculation extends Model
{
    protected $fillable = [
        'contract_id', 'formula_version_id', 'input_values',
        'calculation_steps', 'result', 'calculated_at',
    ];

    protected $casts = [
        'input_values' => 'array',
        'calculation_steps' => 'array',
        'calculated_at' => 'datetime',
    ];

    // which contract this was calculated for
    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }

    // which formula version was used
    public function formulaVersion()
    {
        return $this->belongsTo(FormulaVersion::class);
    }
}