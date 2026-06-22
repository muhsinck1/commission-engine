<?php

namespace App\Services\FormulaEngine;

class Tokenizer
{
    public function tokenize(string $expression): array
    {
        $tokens = [];
        $length = strlen($expression);
        $i = 0;

        while ($i < $length) {
            $char = $expression[$i];

            // skip spaces
            if ($char === ' ') {
                $i++;
                continue;
            }

            // brackets
            if ($char === '(' || $char === ')') {
                $tokens[] = $char;
                $i++;
                continue;
            }

            // operators
            if (in_array($char, ['+', '-', '*', '/'])) {
                $tokens[] = $char;
                $i++;
                continue;
            }

            // numbers, including decimals like 0.05
            if (is_numeric($char)) {
                $number = '';
                while ($i < $length && (is_numeric($expression[$i]) || $expression[$i] === '.')) {
                    $number .= $expression[$i];
                    $i++;
                }
                $tokens[] = $number;
                continue;
            }

            // variable names, e.g. AnnualUsage
            if (ctype_alpha($char)) {
                $name = '';
                while ($i < $length && ctype_alnum($expression[$i])) {
                    $name .= $expression[$i];
                    $i++;
                }
                $tokens[] = $name;
                continue;
            }

            // anything else is invalid
            throw new \InvalidArgumentException("Unexpected character: {$char}");
        }

        return $tokens;
    }
}