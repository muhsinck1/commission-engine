<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_version_id')->constrained()->onDelete('cascade');

            $table->string('job_id')->nullable(); // links to the queue job
            $table->integer('affected_contracts')->default(0);
            $table->decimal('old_total', 14, 2)->nullable();
            $table->decimal('new_total', 14, 2)->nullable();
            $table->decimal('difference', 14, 2)->nullable();

            // pending while job runs, done when finished
            $table->string('status')->default('pending');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_results');
    }
};