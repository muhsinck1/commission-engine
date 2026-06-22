<?php

namespace App\Services\FormulaEngine;

class Evaluator
{
    private array $steps = [];

    // walks the tree, plugs in real values, returns the result and the steps taken
    public function evaluate(array $tree, array $variables): array
    {
        $this->steps = [];
        $result = $this->evaluateNode($tree, $variables);

        return [
            'result' => $result,
            'steps' => $this->steps,
        ];
    }

    private function evaluateNode(array $node, array $variables): float
    {
        // a plain number, e.g. 0.05 — nothing more to calculate
        if ($node['type'] === 'number') {
            return $node['value'];
        }

        // a variable, e.g. AnnualUsage — look up its real value
        if ($node['type'] === 'variable') {
            $name = $node['name'];

            if (!array_key_exists($name, $variables)) {
                throw new \InvalidArgumentException("Unknown variable: {$name}");
            }

            return (float) $variables[$name];
        }

        // a binary operation, e.g. left + right — calculate both sides first
        if ($node['type'] === 'binary') {
            $left = $this->evaluateNode($node['left'], $variables);
            $right = $this->evaluateNode($node['right'], $variables);

            $result = match ($node['operator']) {
                '+' => $left + $right,
                '-' => $left - $right,
                '*' => $left * $right,
                '/' => $this->safeDivide($left, $right),
                default => throw new \InvalidArgumentException("Unknown operator: {$node['operator']}"),
            };

            $this->steps[] = [
                'operation' => "{$left} {$node['operator']} {$right}",
                'result' => $result,
            ];

            return $result;
        }

        throw new \InvalidArgumentException("Unknown node type: {$node['type']}");
    }

    private function safeDivide(float $left, float $right): float
    {
        if ($right == 0) {
            throw new \InvalidArgumentException('Division by zero');
        }

        return $left / $right;
    }
}