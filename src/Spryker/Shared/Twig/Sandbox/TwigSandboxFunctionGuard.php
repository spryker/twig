<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Closure;
use Stringable;
use Symfony\Component\HttpKernel\Controller\ControllerReference;
use Twig\Sandbox\SecurityError;
use Twig\TwigFunction;

/**
 * Wraps the application functions whose arguments decide what they expose:
 * - `render()` renders only the fragments that the fragment validator accepts, and at most three nested fragments.
 * - `configurationValue()` reads only the configuration keys that the security policy allows.
 * - `configurationValues()` leaves out the configuration keys that the security policy restricts.
 *
 * The arguments are checked as the function receives them, whether they are given by position, by name or spread
 * from a mapping, such as `configurationValue(...{key: 'feature:tab:group:setting'})`. A string-like object, such as
 * the `\Twig\Markup` that a `set` tag captures, is checked and passed as a string. An unknown argument, an argument
 * given twice and a value that is not a string throw a security error as well, so `ACCESS RESTRICTED` replaces the
 * output expression. Every other function is returned unchanged.
 */
class TwigSandboxFunctionGuard implements TwigSandboxFunctionGuardInterface
{
    /**
     * @uses \Symfony\Bridge\Twig\Extension\HttpKernelExtension::getFunctions()
     */
    protected const string FUNCTION_NAME_RENDER = 'render';

    /**
     * @uses \Spryker\Zed\Twig\Communication\Twig\ConfigurationValueTwigFunctionProvider::FUNCTION_NAME
     */
    protected const string FUNCTION_NAME_CONFIGURATION_VALUE = 'configurationValue';

    /**
     * @uses \Spryker\Zed\Twig\Communication\Twig\ConfigurationValuesTwigFunctionProvider::FUNCTION_NAME
     */
    protected const string FUNCTION_NAME_CONFIGURATION_VALUES = 'configurationValues';

    /**
     * @uses \Symfony\Bridge\Twig\Extension\HttpKernelRuntime::renderFragment()
     */
    protected const string ARGUMENT_NAME_URI = 'uri';

    /**
     * @uses \Symfony\Bridge\Twig\Extension\HttpKernelRuntime::renderFragment()
     */
    protected const string ARGUMENT_NAME_OPTIONS = 'options';

    /**
     * @uses \Spryker\Zed\Twig\Communication\Twig\ConfigurationValueTwigFunctionProvider::getFunction()
     */
    protected const string ARGUMENT_NAME_KEY = 'key';

    /**
     * @uses \Spryker\Zed\Twig\Communication\Twig\ConfigurationValueTwigFunctionProvider::getFunction()
     */
    protected const string ARGUMENT_NAME_DEFAULT = 'default';

    /**
     * @uses \Spryker\Zed\Twig\Communication\Twig\ConfigurationValuesTwigFunctionProvider::getFunction()
     */
    protected const string ARGUMENT_NAME_PREFIX = 'prefix';

    /**
     * @var array<string, list<string>>
     */
    protected const array GUARDED_FUNCTION_ARGUMENT_NAMES = [
        self::FUNCTION_NAME_RENDER => [self::ARGUMENT_NAME_URI, self::ARGUMENT_NAME_OPTIONS],
        self::FUNCTION_NAME_CONFIGURATION_VALUE => [self::ARGUMENT_NAME_KEY, self::ARGUMENT_NAME_DEFAULT],
        self::FUNCTION_NAME_CONFIGURATION_VALUES => [self::ARGUMENT_NAME_PREFIX],
    ];

    protected const int MAX_RENDER_DEPTH = 3;

    protected const int POSITION_URI = 0;

    protected const int POSITION_OPTIONS = 1;

    protected const int POSITION_KEY = 0;

    protected const int POSITION_PREFIX = 0;

    /**
     * @uses \Spryker\Shared\Configuration\ConfigurationConstants::STORAGE_KEY_SEPARATOR
     */
    protected const string CONFIGURATION_KEY_SEPARATOR = ':';

    protected const string ERROR_MESSAGE_FRAGMENT_NOT_INTERNAL = 'The "%s" function only renders a relative URL or a controller reference of "/"-separated names of letters, digits and hyphens, such as "/module/controller/action", without path segments and query parameters that start with "_", with the inline strategy in the sandbox.';

    protected const string ERROR_MESSAGE_CONFIGURATION_KEY_RESTRICTED = 'The configuration value "%s" is not allowed in the sandbox.';

    protected const string ERROR_MESSAGE_ARGUMENT_NOT_ALLOWED = 'The "%s" function does not accept the "%s" argument in the sandbox.';

    protected const string ERROR_MESSAGE_ARGUMENT_NOT_STRING = 'The "%s" argument of the "%s" function must be a string in the sandbox.';

    protected const string ERROR_MESSAGE_RENDER_DEPTH_EXCEEDED = 'The "%s" function renders at most %d nested fragments in the sandbox.';

    protected static int $renderDepth = 0;

    public function __construct(
        protected TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy,
        protected TwigSandboxFragmentValidatorInterface $twigSandboxFragmentValidator
    ) {
    }

    public function guard(TwigFunction $twigFunction): TwigFunction
    {
        $callable = $twigFunction->getCallable();

        if (!is_callable($callable)) {
            return $twigFunction;
        }

        if ($twigFunction->getName() === static::FUNCTION_NAME_RENDER) {
            return $this->createGuardedFunction($twigFunction, $this->createRenderCallable($callable));
        }

        if ($twigFunction->getName() === static::FUNCTION_NAME_CONFIGURATION_VALUE) {
            return $this->createGuardedFunction($twigFunction, $this->createConfigurationValueCallable($callable));
        }

        if ($twigFunction->getName() === static::FUNCTION_NAME_CONFIGURATION_VALUES) {
            return $this->createGuardedFunction($twigFunction, $this->createConfigurationValuesCallable($callable));
        }

        return $twigFunction;
    }

    /**
     * @param \Closure(array<int|string, mixed>): mixed $guardedCallable
     */
    protected function createGuardedFunction(TwigFunction $twigFunction, Closure $guardedCallable): TwigFunction
    {
        return new TwigFunction(
            $twigFunction->getName(),
            static fn (mixed ...$arguments): mixed => $guardedCallable($arguments),
            [
                'is_variadic' => true,
                'is_safe_callback' => [$twigFunction, 'getSafe'],
                'node_class' => $twigFunction->getNodeClass(),
            ],
        );
    }

    protected function createRenderCallable(callable $callable): Closure
    {
        return function (array $arguments) use ($callable): mixed {
            $positionalArguments = $this->getPositionalArguments(static::FUNCTION_NAME_RENDER, $arguments);
            $uri = $positionalArguments[static::POSITION_URI] ?? null;
            $options = $positionalArguments[static::POSITION_OPTIONS] ?? [];

            if (!$uri instanceof ControllerReference) {
                $uri = $this->getStringArgument(static::FUNCTION_NAME_RENDER, static::ARGUMENT_NAME_URI, $uri);
            }

            if (!is_array($options) || !$this->twigSandboxFragmentValidator->isInternalFragment($uri, $options)) {
                throw new SecurityError(sprintf(static::ERROR_MESSAGE_FRAGMENT_NOT_INTERNAL, static::FUNCTION_NAME_RENDER));
            }

            $positionalArguments[static::POSITION_URI] = $uri;

            return $this->renderWithinDepth($callable, $positionalArguments);
        };
    }

    /**
     * @param array<int, mixed> $arguments
     *
     * @throws \Twig\Sandbox\SecurityError
     */
    protected function renderWithinDepth(callable $callable, array $arguments): mixed
    {
        if (static::$renderDepth >= static::MAX_RENDER_DEPTH) {
            throw new SecurityError(sprintf(static::ERROR_MESSAGE_RENDER_DEPTH_EXCEEDED, static::FUNCTION_NAME_RENDER, static::MAX_RENDER_DEPTH));
        }

        static::$renderDepth++;

        try {
            return $callable(...$arguments);
        } finally {
            static::$renderDepth--;
        }
    }

    protected function createConfigurationValueCallable(callable $callable): Closure
    {
        return function (array $arguments) use ($callable): mixed {
            $positionalArguments = $this->getPositionalArguments(static::FUNCTION_NAME_CONFIGURATION_VALUE, $arguments);
            $configurationKey = $this->getStringArgument(
                static::FUNCTION_NAME_CONFIGURATION_VALUE,
                static::ARGUMENT_NAME_KEY,
                $positionalArguments[static::POSITION_KEY] ?? null,
            );

            if (!$this->twigSandboxSecurityPolicy->isConfigurationKeyAllowed($configurationKey)) {
                throw new SecurityError(sprintf(static::ERROR_MESSAGE_CONFIGURATION_KEY_RESTRICTED, $configurationKey));
            }

            $positionalArguments[static::POSITION_KEY] = $configurationKey;

            return $callable(...$positionalArguments);
        };
    }

    protected function createConfigurationValuesCallable(callable $callable): Closure
    {
        return function (array $arguments) use ($callable): mixed {
            $positionalArguments = $this->getPositionalArguments(static::FUNCTION_NAME_CONFIGURATION_VALUES, $arguments);
            $prefix = $this->getStringArgument(
                static::FUNCTION_NAME_CONFIGURATION_VALUES,
                static::ARGUMENT_NAME_PREFIX,
                $positionalArguments[static::POSITION_PREFIX] ?? null,
            );
            $positionalArguments[static::POSITION_PREFIX] = $prefix;
            $configurationValues = $callable(...$positionalArguments);

            if (!is_array($configurationValues)) {
                return $configurationValues;
            }

            return $this->filterAllowedConfigurationValues($configurationValues, $prefix);
        };
    }

    /**
     * @param array<int|string, mixed> $configurationValues
     *
     * @return array<int|string, mixed>
     */
    protected function filterAllowedConfigurationValues(array $configurationValues, string $prefix): array
    {
        $configurationKeys = [];

        foreach (array_keys($configurationValues) as $relativeKey) {
            $configurationKeys[$prefix . static::CONFIGURATION_KEY_SEPARATOR . $relativeKey] = $relativeKey;
        }

        $allowedConfigurationKeys = array_flip($this->twigSandboxSecurityPolicy->getAllowedConfigurationKeys(array_keys($configurationKeys)));
        $allowedConfigurationValues = [];

        foreach ($configurationKeys as $configurationKey => $relativeKey) {
            if (isset($allowedConfigurationKeys[$configurationKey])) {
                $allowedConfigurationValues[$relativeKey] = $configurationValues[$relativeKey];
            }
        }

        return $allowedConfigurationValues;
    }

    /**
     * @param array<int|string, mixed> $arguments
     *
     * @throws \Twig\Sandbox\SecurityError
     *
     * @return array<int, mixed>
     */
    protected function getPositionalArguments(string $functionName, array $arguments): array
    {
        $argumentNames = static::GUARDED_FUNCTION_ARGUMENT_NAMES[$functionName];
        $positionalArguments = [];

        foreach ($arguments as $argumentKey => $argument) {
            $position = is_int($argumentKey) ? $argumentKey : array_search($argumentKey, $argumentNames, true);

            if ($position === false || !isset($argumentNames[$position]) || array_key_exists($position, $positionalArguments)) {
                throw new SecurityError(sprintf(static::ERROR_MESSAGE_ARGUMENT_NOT_ALLOWED, $functionName, $argumentKey));
            }

            $positionalArguments[$position] = $argument;
        }

        ksort($positionalArguments);

        return $positionalArguments;
    }

    /**
     * @throws \Twig\Sandbox\SecurityError
     */
    protected function getStringArgument(string $functionName, string $argumentName, mixed $argument): string
    {
        if ($argument instanceof Stringable) {
            return (string)$argument;
        }

        if (!is_string($argument)) {
            throw new SecurityError(sprintf(static::ERROR_MESSAGE_ARGUMENT_NOT_STRING, $argumentName, $functionName));
        }

        return $argument;
    }
}
