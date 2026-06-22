<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimulationResult extends Model
{
    protected $fillable = [
        'formula_version_id', 'job_id', 'affected_contracts',
        'old_total', 'new_total', 'difference', 'status',
    ];

    // which formula version this simulation was testing
    public function formulaVersion()
    {
        return $this->belongsTo(FormulaVersion::class);
    }
}