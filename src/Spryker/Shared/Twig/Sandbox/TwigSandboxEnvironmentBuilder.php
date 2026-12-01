<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Spryker\Shared\Twig\Exception\TwigSandboxNotSupportedException;
use Spryker\Shared\Twig\TwigConfig;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Extension\EscaperExtension;
use Twig\Loader\ArrayLoader;
use Twig\NodeVisitor\NodeVisitorInterface;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\Sandbox\Sandbox;
use Twig\TwigFilter;
use Twig\TwigFunction;
use WeakMap;

/**
 * Builds a dedicated, always-sandboxed environment with the filters, functions and tests of the
 * application environment. It has no globals, and it loads only the application templates whose names
 * the security policy allows, which are sandboxed as well.
 *
 * The filters, functions and tests that the security policy restricts are replaced with callables that throw
 * a security error, and the functions whose arguments decide what they expose, such as `render()` and
 * `configurationValue()`, check their arguments. Every output expression passes a security error to the security
 * error handler, which renders `ACCESS RESTRICTED` and logs the error, or throws it in debug mode, so a restricted
 * call replaces only its own output expression. Twig core functions are taken from the sandbox environment, never
 * from the application environment: `include()` and `source()` would load templates with the application loader
 * outside the sandbox.
 *
 * The environment is built once per application environment and reused, together with its compiled templates.
 * It is not built below Twig 3.29: earlier versions have known sandbox bypasses, Twig 2 included.
 */
class TwigSandboxEnvironmentBuilder implements TwigSandboxEnvironmentBuilderInterface
{
    protected const string STRING_TEMPLATE_NAME = '__string_template__';

    protected const int MINIMUM_TWIG_VERSION_ID = 32900;

    protected const string MINIMUM_TWIG_VERSION = '3.29.0';

    /**
     * @var \WeakMap<\Twig\Environment, \Twig\Environment>
     */
    protected WeakMap $sandboxEnvironments;

    public function __construct(
        protected TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy,
        protected TwigSandboxFunctionGuardInterface $twigSandboxFunctionGuard,
        protected TwigSandboxRestrictedCallableExpanderInterface $twigSandboxRestrictedCallableExpander,
        protected TwigSandboxApplicationCallableBinderInterface $twigSandboxApplicationCallableBinder,
        protected TwigSandboxSecurityErrorHandlerInterface $twigSandboxSecurityErrorHandler,
        protected NodeVisitorInterface $twigSandboxNodeVisitor
    ) {
        $this->sandboxEnvironments = new WeakMap();
    }

    /**
     * @throws \Spryker\Shared\Twig\Exception\TwigSandboxNotSupportedException
     */
    public function build(Environment $applicationEnvironment): Environment
    {
        if ($this->getTwigVersionId() < static::MINIMUM_TWIG_VERSION_ID) {
            throw new TwigSandboxNotSupportedException(sprintf(
                'The Twig sandbox needs twig/twig %s or later, %s is installed.',
                static::MINIMUM_TWIG_VERSION,
                Environment::VERSION,
            ));
        }

        if (!$this->sandboxEnvironments->offsetExists($applicationEnvironment)) {
            $this->sandboxEnvironments->offsetSet($applicationEnvironment, $this->createSandboxEnvironment($applicationEnvironment));
        }

        return $this->sandboxEnvironments->offsetGet($applicationEnvironment);
    }

    protected function getTwigVersionId(): int
    {
        return Environment::VERSION_ID;
    }

    protected function createSandboxEnvironment(Environment $applicationEnvironment): Environment
    {
        $sandboxEnvironment = new Environment(
            new TwigSandboxLoader($applicationEnvironment->getLoader(), $this->twigSandboxSecurityPolicy),
            $this->getEnvironmentOptions($applicationEnvironment),
        );
        $coreEnvironment = new Environment(new ArrayLoader());
        $applicationFilters = $this->getFilters($applicationEnvironment);
        $applicationFunctions = $this->getFunctions($applicationEnvironment);
        $applicationTests = $this->getTests($applicationEnvironment);
        $coreFunctions = $this->getFunctions($coreEnvironment);

        $this->copyCoreExtensionSettings($applicationEnvironment, $sandboxEnvironment);
        $this->twigSandboxRestrictedCallableExpander->expand(
            $sandboxEnvironment,
            [...array_keys($applicationFilters), ...array_keys($this->getFilters($coreEnvironment))],
            [...array_keys($applicationFunctions), ...array_keys($coreFunctions)],
            [...array_keys($applicationTests), ...array_keys($this->getTests($coreEnvironment))],
        );
        $this->addFilters($applicationFilters, $applicationEnvironment, $sandboxEnvironment);
        $this->addFunctions($applicationFunctions, $coreFunctions, $applicationEnvironment, $sandboxEnvironment);
        $this->addTests($applicationTests, $sandboxEnvironment);
        $sandboxEnvironment->addNodeVisitor($this->twigSandboxNodeVisitor);
        $sandboxEnvironment->addRuntimeLoader(new FactoryRuntimeLoader([
            TwigSandboxSecurityErrorHandlerInterface::class => fn (): TwigSandboxSecurityErrorHandlerInterface => $this->twigSandboxSecurityErrorHandler,
        ]));
        new Sandbox($sandboxEnvironment, $this->twigSandboxSecurityPolicy);

        return $sandboxEnvironment;
    }

    /**
     * @return array<string, \Twig\TwigFilter>
     */
    protected function getFilters(Environment $environment): array
    {
        /** @phpstan-ignore method.internal */
        return $environment->getFilters();
    }

    /**
     * @return array<string, \Twig\TwigFunction>
     */
    protected function getFunctions(Environment $environment): array
    {
        /** @phpstan-ignore method.internal */
        return $environment->getFunctions();
    }

    /**
     * @return array<string, \Twig\TwigTest>
     */
    protected function getTests(Environment $environment): array
    {
        /** @phpstan-ignore method.internal */
        return $environment->getTests();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getEnvironmentOptions(Environment $applicationEnvironment): array
    {
        return [
            'debug' => $applicationEnvironment->isDebug(),
            'charset' => $applicationEnvironment->getCharset(),
            'strict_variables' => $applicationEnvironment->isStrictVariables(),
            'auto_reload' => $applicationEnvironment->isAutoReload(),
            'cache' => $applicationEnvironment->getCache(false),
            'autoescape' => $applicationEnvironment->getExtension(EscaperExtension::class)->getDefaultStrategy(static::STRING_TEMPLATE_NAME),
        ];
    }

    protected function copyCoreExtensionSettings(Environment $applicationEnvironment, Environment $sandboxEnvironment): void
    {
        $applicationCoreExtension = $applicationEnvironment->getExtension(CoreExtension::class);
        $sandboxCoreExtension = $sandboxEnvironment->getExtension(CoreExtension::class);

        $sandboxCoreExtension->setTimezone($applicationCoreExtension->getTimezone());
        $sandboxCoreExtension->setDateFormat(...$applicationCoreExtension->getDateFormat());
        $sandboxCoreExtension->setNumberFormat(...$applicationCoreExtension->getNumberFormat());
    }

    /**
     * @param array<string, \Twig\TwigFilter> $applicationFilters
     */
    protected function addFilters(array $applicationFilters, Environment $applicationEnvironment, Environment $sandboxEnvironment): void
    {
        foreach ($applicationFilters as $filterName => $twigFilter) {
            if (!$this->twigSandboxSecurityPolicy->isFilterAllowed($filterName)) {
                continue;
            }

            $sandboxEnvironment->addFilter($this->createSandboxFilter($twigFilter, $applicationEnvironment, $sandboxEnvironment));
        }
    }

    protected function createSandboxFilter(TwigFilter $twigFilter, Environment $applicationEnvironment, Environment $sandboxEnvironment): TwigFilter
    {
        if ($twigFilter->getName() === TwigConfig::FILTER_NAME_EXECUTE_FILTER_IF_EXISTS) {
            return $this->createExecuteFilterIfExistsFilter($sandboxEnvironment);
        }

        return $this->twigSandboxApplicationCallableBinder->bindFilter($twigFilter, $applicationEnvironment, $sandboxEnvironment);
    }

    protected function createExecuteFilterIfExistsFilter(Environment $sandboxEnvironment): TwigFilter
    {
        return new TwigFilter(
            TwigConfig::FILTER_NAME_EXECUTE_FILTER_IF_EXISTS,
            function ($filterInput, string $filterName, ...$filterArguments) use ($sandboxEnvironment) {
                $filterCallable = $this->findAllowedFilterCallable($sandboxEnvironment, $filterName);

                if ($filterCallable === null) {
                    return $filterInput;
                }

                return $filterCallable($filterInput, ...$filterArguments);
            },
        );
    }

    protected function findAllowedFilterCallable(Environment $sandboxEnvironment, string $filterName): ?callable
    {
        if (!$this->twigSandboxSecurityPolicy->isFilterAllowed($filterName)) {
            return null;
        }

        /** @phpstan-ignore method.internal */
        $filterCallable = $sandboxEnvironment->getFilter($filterName)?->getCallable();

        return is_callable($filterCallable) ? $filterCallable : null;
    }

    /**
     * @param array<string, \Twig\TwigFunction> $applicationFunctions
     * @param array<string, \Twig\TwigFunction> $coreFunctions
     */
    protected function addFunctions(
        array $applicationFunctions,
        array $coreFunctions,
        Environment $applicationEnvironment,
        Environment $sandboxEnvironment
    ): void {
        foreach ($applicationFunctions as $functionName => $twigFunction) {
            if (!$this->twigSandboxSecurityPolicy->isFunctionAllowed($functionName) || $this->isCoreFunction($twigFunction, $coreFunctions)) {
                continue;
            }

            $sandboxFunction = $this->twigSandboxApplicationCallableBinder->bindFunction($twigFunction, $applicationEnvironment, $sandboxEnvironment);
            $sandboxEnvironment->addFunction($this->twigSandboxFunctionGuard->guard($sandboxFunction));
        }
    }

    /**
     * @param array<string, \Twig\TwigFunction> $coreFunctions
     */
    protected function isCoreFunction(TwigFunction $twigFunction, array $coreFunctions): bool
    {
        $coreFunction = $coreFunctions[$twigFunction->getName()] ?? null;

        return $coreFunction !== null && $coreFunction->getCallable() === $twigFunction->getCallable();
    }

    /**
     * @param array<string, \Twig\TwigTest> $applicationTests
     */
    protected function addTests(array $applicationTests, Environment $sandboxEnvironment): void
    {
        foreach ($applicationTests as $testName => $twigTest) {
            if (!$this->twigSandboxSecurityPolicy->isTestAllowed($testName)) {
                continue;
            }

            $sandboxEnvironment->addTest($twigTest);
        }
    }
}
