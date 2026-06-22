<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    protected $fillable = [
        'customer_name', 'annual_usage', 'contract_value',
        'contract_length', 'risk_score',
    ];

    // a contract may be calculated many times
    public function calculations()
    {
        return $this->hasMany(CommissionCalculation::class);
    }
}