<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name'); // customer name
            $table->decimal('annual_usage', 12, 2); // usage value
            $table->decimal('contract_value', 12, 2); // contract worth
            $table->integer('contract_length'); // in months
            $table->decimal('risk_score', 5, 2)->nullable(); // risk rating
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};