<?php
// step 4: works out calculation order, and catches impossible loops
namespace App\Services\FormulaEngine;

class DependencyResolver
{
    public function resolve(array $variables): array
    {
        $this->checkForCircularDependency($variables);

        return $this->topologicalSort($variables);
    }

    private function checkForCircularDependency(array $variables): void
    {
        $visited = [];
        $visiting = [];

        foreach (array_keys($variables) as $name) {
            $this->walk($name, $variables, $visited, $visiting);
        }
    }

    private function walk(string $name, array $variables, array &$visited, array &$visiting): void
    {
        if (isset($visited[$name])) {
            return;
        }

        if (isset($visiting[$name])) {
            throw new \InvalidArgumentException("Circular dependency detected: {$name}");
        }

        $visiting[$name] = true;

        $dependencies = $variables[$name] ?? [];

        foreach ($dependencies as $dependency) {
            if (array_key_exists($dependency, $variables)) {
                $this->walk($dependency, $variables, $visited, $visiting);
            }
        }

        unset($visiting[$name]);
        $visited[$name] = true;
    }

    private function topologicalSort(array $variables): array
    {
        $order = [];
        $placed = [];

        // keep looping until every variable has been placed in order
        while (count($order) < count($variables)) {
            $progressMade = false;

            foreach ($variables as $name => $dependencies) {
                if (isset($placed[$name])) {
                    continue;
                }

                // can we place this one yet? only if every dependency
                // it needs is already placed (or isn't a calculated variable at all)
                $ready = true;
                foreach ($dependencies as $dependency) {
                    if (array_key_exists($dependency, $variables) && !isset($placed[$dependency])) {
                        $ready = false;
                        break;
                    }
                }

                if ($ready) {
                    $order[] = $name;
                    $placed[$name] = true;
                    $progressMade = true;
                }
            }

            // safety net — should never trigger since we already checked for
            // circular dependencies, but protects against an infinite loop
            if (!$progressMade) {
                throw new \InvalidArgumentException('Unable to resolve calculation order');
            }
        }

        return $order;
    }
}