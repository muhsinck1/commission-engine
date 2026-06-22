<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Formula extends Model
{
    protected $fillable = ['name', 'description'];

    // many versions over time
    public function versions()
    {
        return $this->hasMany(FormulaVersion::class);
    }

    // shortcut for the active one
    public function activeVersion()
    {
        return $this->hasOne(FormulaVersion::class)->where('is_active', true);
    }
}