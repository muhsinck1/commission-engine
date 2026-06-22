<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormulaVersion extends Model
{
    protected $fillable = [
        'formula_id', 'version_number', 'expression',
        'variables_used', 'is_active', 'activated_at',
    ];

    protected $casts = [
        'variables_used' => 'array',
        'is_active' => 'boolean',
        'activated_at' => 'datetime',
    ];

    // belongs to one formula
    public function formula()
    {
        return $this->belongsTo(Formula::class);
    }

    // a version may have calculated variables, like BaseCommission or BonusCommission
    public function calculatedVariables()
    {
        return $this->hasMany(CalculatedVariable::class);
    }
}