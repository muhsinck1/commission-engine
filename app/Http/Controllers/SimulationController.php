<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\FormulaVersion;
use App\Models\SimulationResult;
use App\Services\FormulaEngine\Tokenizer;
use App\Services\FormulaEngine\Parser;
use App\Services\FormulaEngine\Evaluator;

class SimulationController extends Controller
{
    public function simulate($versionId)
    {
        $newVersion = FormulaVersion::findOrFail($versionId);
        $oldVersion = FormulaVersion::where('formula_id', $newVersion->formula_id)
            ->where('is_active', true)
            ->first();

        $tokenizer = new Tokenizer();
        $parser = new Parser();
        $evaluator = new Evaluator();

        $oldTotal = 0;
        $newTotal = 0;
        $contracts = Contract::all();

        // parse once outside the loop
        $newTree = $parser->parse($tokenizer->tokenize($newVersion->expression));
        $oldTree = $oldVersion
            ? $parser->parse($tokenizer->tokenize($oldVersion->expression))
            : null;

        foreach ($contracts as $contract) {
            $inputs = [
                'AnnualUsage' => $contract->annual_usage,
                'ContractValue' => $contract->contract_value,
                'ContractLength' => $contract->contract_length,
                'RiskScore' => $contract->risk_score,
            ];

            $newResult = $evaluator->evaluate($newTree, $inputs);
            $newTotal += $newResult['result'];

            if ($oldTree) {
                $oldResult = $evaluator->evaluate($oldTree, $inputs);
                $oldTotal += $oldResult['result'];
            }
        }

        $simulationResult = SimulationResult::create([
            'formula_version_id' => $versionId,
            'affected_contracts' => $contracts->count(),
            'old_total' => $oldTotal,
            'new_total' => $newTotal,
            'difference' => $newTotal - $oldTotal,
            'status' => 'completed',
        ]);

        return response()->json($simulationResult, 202);
    }

    public function result($simulationId)
    {
        $result = SimulationResult::findOrFail($simulationId);
        return response()->json($result);
    }
}