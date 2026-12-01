<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Environment;
use Twig\Sandbox\SecurityNotAllowedFilterError;
use Twig\Sandbox\SecurityNotAllowedFunctionError;
use Twig\Sandbox\SecurityNotAllowedTestError;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

/**
 * Adds a callable that throws a security error for every given filter, function and test name, of the application
 * environment and of Twig core, that the security policy restricts, and for every restricted name, so a restricted
 * name that no extension provides is restricted as well, not unknown. A restricted name of Twig core replaces the
 * core callable, as the callables added to an environment are registered after its extensions. The callables accept
 * any arguments, named ones included, so a restricted call fails when it runs, not when the template is compiled.
 *
 * The sandbox environment adds them before its allowed callables, so a restricted dynamic name, such as `chart*`,
 * is matched before a broader allowed one, such as `c*`.
 */
class TwigSandboxRestrictedCallableExpander implements TwigSandboxRestrictedCallableExpanderInterface
{
    protected const string DYNAMIC_NAME_WILDCARD = '*';

    public function __construct(protected TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy)
    {
    }

    /**
     * @param array<string> $filterNames
     * @param array<string> $functionNames
     * @param array<string> $testNames
     */
    public function expand(Environment $sandboxEnvironment, array $filterNames, array $functionNames, array $testNames): Environment
    {
        foreach ($this->getUniqueNames($filterNames, $this->twigSandboxSecurityPolicy->getRestrictedFilterNames()) as $filterName) {
            if (!$this->twigSandboxSecurityPolicy->isFilterAllowed($filterName)) {
                $sandboxEnvironment->addFilter($this->createRestrictedFilter($filterName));
            }
        }

        foreach ($this->getUniqueNames($functionNames, $this->twigSandboxSecurityPolicy->getRestrictedFunctionNames()) as $functionName) {
            if (!$this->twigSandboxSecurityPolicy->isFunctionAllowed($functionName)) {
                $sandboxEnvironment->addFunction($this->createRestrictedFunction($functionName));
            }
        }

        foreach ($this->getUniqueNames($testNames, $this->twigSandboxSecurityPolicy->getRestrictedTestNames()) as $testName) {
            if (!$this->twigSandboxSecurityPolicy->isTestAllowed($testName)) {
                $sandboxEnvironment->addTest($this->createRestrictedTest($testName));
            }
        }

        return $sandboxEnvironment;
    }

    /**
     * @param array<string> $names
     * @param array<string> $restrictedNames
     *
     * @return array<string>
     */
    protected function getUniqueNames(array $names, array $restrictedNames): array
    {
        return array_values(array_unique([...$names, ...$restrictedNames]));
    }

    protected function createRestrictedFilter(string $filterName): TwigFilter
    {
        $throwSecurityError = static function () use ($filterName): never {
            throw new SecurityNotAllowedFilterError(sprintf('Filter "%s" is not allowed.', $filterName), $filterName);
        };

        if (!$this->isDynamicName($filterName)) {
            return new TwigFilter($filterName, static fn (mixed $value, array $arguments = []) => $throwSecurityError(), ['is_variadic' => true]);
        }

        return new TwigFilter($filterName, static fn (string $dynamicName, mixed $value, array $arguments = []) => $throwSecurityError(), ['is_variadic' => true]);
    }

    protected function createRestrictedFunction(string $functionName): TwigFunction
    {
        $throwSecurityError = static function () use ($functionName): never {
            throw new SecurityNotAllowedFunctionError(sprintf('Function "%s" is not allowed.', $functionName), $functionName);
        };

        if (!$this->isDynamicName($functionName)) {
            return new TwigFunction($functionName, static fn (array $arguments = []) => $throwSecurityError(), ['is_variadic' => true]);
        }

        return new TwigFunction($functionName, static fn (string $dynamicName, array $arguments = []) => $throwSecurityError(), ['is_variadic' => true]);
    }

    protected function createRestrictedTest(string $testName): TwigTest
    {
        $throwSecurityError = static function () use ($testName): never {
            throw new SecurityNotAllowedTestError(sprintf('Test "%s" is not allowed.', $testName), $testName);
        };

        if (!$this->isDynamicName($testName)) {
            return new TwigTest($testName, static fn (mixed $value, array $arguments = []) => $throwSecurityError(), ['is_variadic' => true]);
        }

        return new TwigTest($testName, static fn (string $dynamicName, mixed $value, array $arguments = []) => $throwSecurityError(), ['is_variadic' => true]);
    }

    protected function isDynamicName(string $name): bool
    {
        return str_contains($name, static::DYNAMIC_NAME_WILDCARD);
    }
}
