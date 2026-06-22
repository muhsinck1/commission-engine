<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContractSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('contracts')->insert([
            ['customer_name' => 'Acme Energy Ltd', 'annual_usage' => 50000, 'contract_value' => 25000, 'contract_length' => 12, 'risk_score' => 1.5, 'created_at' => now(), 'updated_at' => now()],
            ['customer_name' => 'Brightfield Industries', 'annual_usage' => 120000, 'contract_value' => 60000, 'contract_length' => 24, 'risk_score' => 2.0, 'created_at' => now(), 'updated_at' => now()],
            ['customer_name' => 'Northern Power Co', 'annual_usage' => 75000, 'contract_value' => 40000, 'contract_length' => 18, 'risk_score' => 1.2, 'created_at' => now(), 'updated_at' => now()],
            ['customer_name' => 'Solaris Group', 'annual_usage' => 200000, 'contract_value' => 95000, 'contract_length' => 36, 'risk_score' => 3.0, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}