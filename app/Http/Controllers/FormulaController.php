<?php

namespace App\Http\Controllers;

use App\Models\Formula;
use App\Models\FormulaVersion;
use App\Services\FormulaEngine\Tokenizer;
use App\Services\FormulaEngine\Parser;
use Illuminate\Http\Request;

class FormulaController extends Controller
{
    // get all formulas with their versions
    public function index()
    {
        return response()->json(Formula::with('versions')->get());
    }

    // create a new formula
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $formula = Formula::create(
            $request->only(['name', 'description'])
        );

        return response()->json($formula, 201);
    }

    // create a new version, check it parses before saving
    public function storeVersion(Request $request, $formulaId)
    {
        $formula = Formula::findOrFail($formulaId);

        $request->validate([
            'expression' => 'required|string',
        ]);

        try {

            $variablesUsed = $this->validateExpression(
                $request->expression
            );

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 422);

        }

        $nextVersionNumber =
            ($formula->versions()->max('version_number') ?? 0) + 1;

        $version = FormulaVersion::create([
            'formula_id' => $formula->id,
            'version_number' => $nextVersionNumber,
            'expression' => $request->expression,
            'variables_used' => $variablesUsed,
            'is_active' => false,
        ]);

        return response()->json($version, 201);
    }

    // turn this version on, turn every other version of this formula off
    public function activate($versionId)
    {
        $version = FormulaVersion::findOrFail($versionId);

        FormulaVersion::where(
            'formula_id',
            $version->formula_id
        )->update([
            'is_active' => false
        ]);

        $version->update([
            'is_active' => true,
            'activated_at' => now(),
        ]);

        return response()->json($version);
    }

    // checks the formula is valid, returns the variable names used
    private function validateExpression(string $expression): array
    {
        $tokenizer = new Tokenizer();
        $parser = new Parser();

        $tokens = $tokenizer->tokenize($expression);
        $parser->parse($tokens);

        return array_values(
            array_unique(
                array_filter($tokens, function ($token) {
                    return ctype_alpha($token[0] ?? '');
                })
            )
        );
    }
}