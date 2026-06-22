<?php
// step 2: turns tokens into a tree, respecting math order
namespace App\Services\FormulaEngine;

class Parser
{
    private array $tokens;
    private int $position;

    // turns tokens into a tree for math problem solving
    public function parse(array $tokens): array
    {
        $this->tokens = $tokens;
        $this->position = 0;

        $result = $this->parseExpression();

        // if there are tokens left over after parsing, the formula is malformed
        if ($this->position < count($this->tokens)) {
            throw new \InvalidArgumentException(
                "Unexpected token: {$this->tokens[$this->position]}"
            );
        }

        return $result;
    }

    private function parseExpression(): array
    {
        $left = $this->parseTerm();

        while ($this->position < count($this->tokens) &&
               in_array($this->tokens[$this->position], ['+', '-'])) {

            $operator = $this->tokens[$this->position];
            $this->position++;
            $right = $this->parseTerm();

            $left = [
                'type' => 'binary',
                'operator' => $operator,
                'left' => $left,
                'right' => $right,
            ];
        }

        return $left;
    }

    private function parseTerm(): array
    {
        $left = $this->parseFactor();

        while ($this->position < count($this->tokens) &&
               in_array($this->tokens[$this->position], ['*', '/'])) {

            $operator = $this->tokens[$this->position];
            $this->position++;
            $right = $this->parseFactor();

            $left = [
                'type' => 'binary',
                'operator' => $operator,
                'left' => $left,
                'right' => $right,
            ];
        }

        return $left;
    }

    private function parseFactor(): array
    {
        if ($this->position >= count($this->tokens)) {
            throw new \InvalidArgumentException('Unexpected end of formula');
        }

        $token = $this->tokens[$this->position];

        if ($token === '(') {
            $this->position++;
            $result = $this->parseExpression();

            if (($this->tokens[$this->position] ?? null) !== ')') {
                throw new \InvalidArgumentException('Expected closing bracket');
            }
            $this->position++;

            return $result;
        }

        if (is_numeric($token)) {
            $this->position++;
            return ['type' => 'number', 'value' => (float) $token];
        }

        // a valid variable name must start with a letter — anything else here is invalid,
        // e.g. a stray operator like * appearing where a number/variable was expected
        if (ctype_alpha($token[0] ?? '')) {
            $this->position++;
            return ['type' => 'variable', 'name' => $token];
        }

        throw new \InvalidArgumentException("Unexpected token: {$token}");
    }
}