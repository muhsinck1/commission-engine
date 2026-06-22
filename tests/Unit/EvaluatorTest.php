<?php
// tests for the formula calculator

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\FormulaEngine\Tokenizer;
use App\Services\FormulaEngine\Parser;
use App\Services\FormulaEngine\Evaluator;

class EvaluatorTest extends TestCase
{
    private function calculate(string $expression, array $variables): float
    {
        $tokenizer = new Tokenizer();
        $parser = new Parser();
        $evaluator = new Evaluator();

        $tokens = $tokenizer->tokenize($expression);
        $tree = $parser->parse($tokens);
        $output = $evaluator->evaluate($tree, $variables);

        return $output['result'];
    }

    public function test_simple_addition()
    {
        $result = $this->calculate("2 + 3", []);
        $this->assertEquals(5, $result);
    }

    public function test_multiplication_before_addition()
    {
        $result = $this->calculate("2 + 3 * 4", []);
        $this->assertEquals(14, $result);
    }

    public function test_brackets_override_priority()
    {
        $result = $this->calculate("(2 + 3) * 4", []);
        $this->assertEquals(20, $result);
    }

    public function test_variables_get_substituted()
    {
        $result = $this->calculate("AnnualUsage * 0.05", ['AnnualUsage' => 50000]);
        $this->assertEquals(2500, $result);
    }

    public function test_the_brief_example_formula()
    {
        $result = $this->calculate(
            "(AnnualUsage * 0.05) + (ContractLength * 100)",
            ['AnnualUsage' => 50000, 'ContractLength' => 12]
        );
        $this->assertEquals(3700, $result);
    }

    public function test_division_by_zero_throws_exception()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculate("10 / 0", []);
    }

    public function test_unknown_variable_throws_exception()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculate("SomeUnknownVariable * 2", []);
    }

    public function test_invalid_double_operator_throws_exception()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculate("AnnualUsage * * 0.05", ['AnnualUsage' => 50000]);
    }

    public function test_unmatched_bracket_throws_exception()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculate("(2 + 3", []);
    }
}