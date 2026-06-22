<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculated_variables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_version_id')->constrained()->onDelete('cascade');

            // e.g. "BaseCommission"
            $table->string('name');

            // e.g. "AnnualUsage * 0.05"
            $table->text('expression');

            // other variable names this one needs first, e.g. ["AnnualUsage"]
            $table->json('depends_on')->nullable();

            // order to calculate in, worked out from depends_on
            $table->integer('calculation_order')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculated_variables');
    }
};