<?php
// tests for the dependency order checker

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\FormulaEngine\DependencyResolver;

class DependencyResolverTest extends TestCase
{
    public function test_simple_chain_resolves_correctly()
    {
        $resolver = new DependencyResolver();

        $order = $resolver->resolve([
            'BaseCommission' => ['AnnualUsage'],
            'BonusCommission' => ['BaseCommission'],
        ]);

        $this->assertEquals(['BaseCommission', 'BonusCommission'], $order);
    }

    public function test_the_brief_example_resolves_correctly()
    {
        $resolver = new DependencyResolver();

        $order = $resolver->resolve([
            'FinalCommission' => ['BaseCommission', 'BonusCommission'],
            'BaseCommission' => ['AnnualUsage'],
            'BonusCommission' => ['BaseCommission'],
        ]);

        $this->assertEquals(['BaseCommission', 'BonusCommission', 'FinalCommission'], $order);
    }

    public function test_direct_circular_dependency_throws_exception()
    {
        $this->expectException(\InvalidArgumentException::class);

        $resolver = new DependencyResolver();
        $resolver->resolve(['A' => ['B'], 'B' => ['A']]);
    }

    public function test_no_dependencies_still_works()
    {
        $resolver = new DependencyResolver();

        $order = $resolver->resolve(['BaseCommission' => []]);

        $this->assertEquals(['BaseCommission'], $order);
    }
}