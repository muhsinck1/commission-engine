<?php
// all the api endpoints for formulas and contracts

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FormulaController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\SimulationController;

Route::get('/formulas', [FormulaController::class, 'index']);
Route::post('/formulas', [FormulaController::class, 'store']);
Route::post('/formulas/{formulaId}/versions', [FormulaController::class, 'storeVersion']);
Route::post('/formula-versions/{versionId}/activate', [FormulaController::class, 'activate']);

Route::get('/contracts', [ContractController::class, 'index']);
Route::post('/contracts/{contractId}/calculate/{formula}', [ContractController::class, 'calculate']);
Route::get('/contracts/{contractId}/calculations', [ContractController::class, 'calculations']);

Route::post('/formula-versions/{versionId}/simulate', [SimulationController::class, 'simulate']);
Route::get('/simulations/{simulationId}', [SimulationController::class, 'result']);