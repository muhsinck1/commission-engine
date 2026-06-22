<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->onDelete('cascade');
            $table->foreignId('formula_version_id')->constrained()->onDelete('cascade');

            $table->json('input_values'); // contract values used
            $table->json('calculation_steps'); // step by step trace, for audit
            $table->decimal('result', 12, 2); // final commission amount

            $table->timestamp('calculated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_calculations');
    }
};