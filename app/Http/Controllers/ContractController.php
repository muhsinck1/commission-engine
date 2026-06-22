<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Formula;
use App\Models\CommissionCalculation;
use App\Services\FormulaEngine\Tokenizer;
use App\Services\FormulaEngine\Parser;
use App\Services\FormulaEngine\Evaluator;

class ContractController extends Controller
{
    // list all contracts
    public function index()
    {
        return response()->json(Contract::all());
    }

    // run the active formula against one contract, save the result
    public function calculate($contractId, Formula $formula)
    {
        $contract = Contract::findOrFail($contractId);
        $activeVersion = $formula->activeVersion;

        if (!$activeVersion) {
            return response()->json(['error' => 'No active formula version'], 422);
        }

        $inputValues = [
            'AnnualUsage' => $contract->annual_usage,
            'ContractValue' => $contract->contract_value,
            'ContractLength' => $contract->contract_length,
            'RiskScore' => $contract->risk_score,
        ];

        $tokenizer = new Tokenizer();
        $parser = new Parser();
        $evaluator = new Evaluator();

        $tokens = $tokenizer->tokenize($activeVersion->expression);
        $tree = $parser->parse($tokens);
        $output = $evaluator->evaluate($tree, $inputValues);

        $calculation = CommissionCalculation::create([
            'contract_id' => $contract->id,
            'formula_version_id' => $activeVersion->id,
            'input_values' => $inputValues,
            'calculation_steps' => $output['steps'],
            'result' => $output['result'],
            'calculated_at' => now(),
        ]);

        return response()->json($calculation, 201);
    }

    // the audit trail — every past calculation for this contract
    public function calculations($contractId)
    {
        $contract = Contract::findOrFail($contractId);

        return response()->json($contract->calculations()->with('formulaVersion')->get());
    }
}