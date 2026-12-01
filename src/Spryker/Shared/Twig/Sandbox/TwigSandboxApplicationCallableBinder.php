<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Closure;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionParameter;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Extension\ExtensionInterface;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Binds an application filter or function copied into the sandbox environment to the application environment:
 * a method of a Twig extension or of a Twig runtime that only the application environment can load, such as
 * `trans`, is called on the application instance. A function that needs the Twig environment or context is
 * called with the application environment and the application globals, so it can render its own templates
 * outside the sandbox.
 */
class TwigSandboxApplicationCallableBinder implements TwigSandboxApplicationCallableBinderInterface
{
    protected const string STATIC_METHOD_SEPARATOR = '::';

    protected const string ANONYMOUS_CLOSURE_NAME = '{closure';

    protected const string DYNAMIC_NAME_WILDCARD = '*';

    public function bindFilter(TwigFilter $twigFilter, Environment $applicationEnvironment, Environment $sandboxEnvironment): TwigFilter
    {
        $applicationCallable = $this->findApplicationBoundCallable($twigFilter->getCallable(), $applicationEnvironment, $sandboxEnvironment);

        if ($applicationCallable === null) {
            return $twigFilter;
        }

        $injectedArgumentCount = $this->getInjectedArgumentCount($twigFilter);
        $variadicCallable = $this->findVariadicCallable(
            $injectedArgumentCount,
            $this->createForwardingCallable($twigFilter, $applicationCallable, $injectedArgumentCount),
        );

        if ($variadicCallable === null) {
            return $twigFilter;
        }

        return new TwigFilter($twigFilter->getName(), $variadicCallable, [
            'needs_charset' => $twigFilter->needsCharset(),
            'needs_environment' => $twigFilter->needsEnvironment(),
            'needs_context' => $twigFilter->needsContext(),
            'needs_is_sandboxed' => $twigFilter->needsIsSandboxed(),
            'is_variadic' => true,
            'is_safe_callback' => [$twigFilter, 'getSafe'],
            'pre_escape' => $twigFilter->getPreEscape(),
            'preserves_safety' => $twigFilter->getPreservesSafety() ?: null,
            'node_class' => $twigFilter->getNodeClass(),
        ]);
    }

    public function bindFunction(TwigFunction $twigFunction, Environment $applicationEnvironment, Environment $sandboxEnvironment): TwigFunction
    {
        $applicationCallable = $this->findApplicationBoundCallable($twigFunction->getCallable(), $applicationEnvironment, $sandboxEnvironment);
        $callable = $applicationCallable ?? $twigFunction->getCallable();
        $needsEnvironment = $twigFunction->needsEnvironment();
        $needsContext = $twigFunction->needsContext();

        if (!is_callable($callable) || ($applicationCallable === null && !$needsEnvironment && !$needsContext)) {
            return $twigFunction;
        }

        $environmentPosition = (int)$twigFunction->needsCharset();
        $contextPosition = $environmentPosition + (int)$needsEnvironment;
        $injectedArgumentCount = $this->getInjectedArgumentCount($twigFunction);
        $forwardingCallable = $this->createForwardingCallable($twigFunction, $callable, $injectedArgumentCount);
        $variadicCallable = $this->findVariadicCallable(
            $injectedArgumentCount,
            function (array $injectedArguments, array $arguments) use ($forwardingCallable, $applicationEnvironment, $needsEnvironment, $needsContext, $environmentPosition, $contextPosition) {
                if ($needsEnvironment) {
                    $injectedArguments[$environmentPosition] = $applicationEnvironment;
                }

                if ($needsContext) {
                    $injectedArguments[$contextPosition] += $applicationEnvironment->getGlobals();
                }

                return $forwardingCallable($injectedArguments, $arguments);
            },
        );

        if ($variadicCallable === null) {
            return $twigFunction;
        }

        return new TwigFunction(
            $twigFunction->getName(),
            $variadicCallable,
            [
                'needs_charset' => $twigFunction->needsCharset(),
                'needs_environment' => $needsEnvironment,
                'needs_context' => $needsContext,
                'needs_is_sandboxed' => $twigFunction->needsIsSandboxed(),
                'is_variadic' => true,
                'is_safe_callback' => [$twigFunction, 'getSafe'],
                'node_class' => $twigFunction->getNodeClass(),
            ],
        );
    }

    /**
     * Twig passes the arguments it adds itself first: the charset, the environment, the context, the sandbox flag,
     * the parts of a dynamic name that the `*` of the name matched and, for a filter, the filtered value.
     */
    protected function getInjectedArgumentCount(TwigFilter|TwigFunction $twigCallable): int
    {
        return $twigCallable->getMinimalNumberOfRequiredArguments() + substr_count($twigCallable->getName(), static::DYNAMIC_NAME_WILDCARD);
    }

    /**
     * Twig maps the arguments of a template to the parameters of the callable it reflects. The callable of the sandbox
     * declares the arguments that Twig adds itself and takes every other argument as a variadic one, so Twig passes
     * the named arguments by their name instead of failing to map them. They are mapped to the parameters of the
     * original callable here, as Twig maps them outside the sandbox.
     * A callable to which Twig adds more than five arguments is copied unchanged.
     *
     * @param \Closure(array<int, mixed>, array<int|string, mixed>): mixed $forwardingCallable
     */
    protected function findVariadicCallable(int $injectedArgumentCount, Closure $forwardingCallable): ?Closure
    {
        $variadicCallables = [
            static fn (mixed ...$arguments): mixed => $forwardingCallable([], $arguments),
            static fn (mixed $argument1, mixed ...$arguments): mixed => $forwardingCallable([$argument1], $arguments),
            static fn (mixed $argument1, mixed $argument2, mixed ...$arguments): mixed => $forwardingCallable([$argument1, $argument2], $arguments),
            static fn (mixed $argument1, mixed $argument2, mixed $argument3, mixed ...$arguments): mixed => $forwardingCallable(
                [$argument1, $argument2, $argument3],
                $arguments,
            ),
            static fn (mixed $argument1, mixed $argument2, mixed $argument3, mixed $argument4, mixed ...$arguments): mixed => $forwardingCallable(
                [$argument1, $argument2, $argument3, $argument4],
                $arguments,
            ),
            static fn (mixed $argument1, mixed $argument2, mixed $argument3, mixed $argument4, mixed $argument5, mixed ...$arguments): mixed => $forwardingCallable(
                [$argument1, $argument2, $argument3, $argument4, $argument5],
                $arguments,
            ),
        ];

        return $variadicCallables[$injectedArgumentCount] ?? null;
    }

    /**
     * @return \Closure(array<int, mixed>, array<int|string, mixed>): mixed
     */
    protected function createForwardingCallable(TwigFilter|TwigFunction $twigCallable, callable $callable, int $injectedArgumentCount): Closure
    {
        $parameters = array_slice($this->reflectCallable($twigCallable->getCallable())->getParameters(), $injectedArgumentCount);
        $variadicParameter = $twigCallable->isVariadic() ? array_pop($parameters) : null;
        $arrayParameter = $variadicParameter?->isVariadic() === false ? $variadicParameter : null;

        return function (array $injectedArguments, array $arguments) use ($callable, $parameters, $arrayParameter): mixed {
            return $callable(...$injectedArguments, ...$this->mapArguments($arguments, $parameters, $arrayParameter));
        };
    }

    /**
     * Maps a named argument to the parameter whose name matches it regardless of case and underscores, as Twig does.
     * A variadic Twig callable whose last parameter is an array, such as `array $values = []`, gets the arguments that
     * match no other parameter in that array. A variadic PHP parameter, such as `string ...$values`, takes them as
     * they are.
     *
     * @param array<int|string, mixed> $arguments
     * @param array<\ReflectionParameter> $parameters
     *
     * @return array<int|string, mixed>
     */
    protected function mapArguments(array $arguments, array $parameters, ?ReflectionParameter $arrayParameter): array
    {
        $parameterNames = $this->getParameterNamesIndexedByNormalizedName($parameters);
        $mappedArguments = [];
        $arrayArguments = [];

        foreach ($arguments as $argumentKey => $argument) {
            $parameterName = is_string($argumentKey) ? ($parameterNames[$this->normalizeArgumentName($argumentKey)] ?? null) : null;

            if ($arrayParameter !== null && $this->isArrayArgument($argumentKey, $parameterName, count($parameters))) {
                $arrayArguments[is_string($argumentKey) ? $argumentKey : count($arrayArguments)] = $argument;

                continue;
            }

            $mappedArguments[$parameterName ?? $argumentKey] = $argument;
        }

        if ($arrayParameter !== null && $arrayArguments !== []) {
            $mappedArguments[$arrayParameter->getName()] = $arrayArguments;
        }

        return $mappedArguments;
    }

    /**
     * @param array<\ReflectionParameter> $parameters
     *
     * @return array<string, string>
     */
    protected function getParameterNamesIndexedByNormalizedName(array $parameters): array
    {
        $parameterNames = [];

        foreach ($parameters as $parameter) {
            $parameterNames[$this->normalizeArgumentName($parameter->getName())] = $parameter->getName();
        }

        return $parameterNames;
    }

    protected function isArrayArgument(int|string $argumentKey, ?string $parameterName, int $parameterCount): bool
    {
        if (is_string($argumentKey)) {
            return $parameterName === null;
        }

        return $argumentKey >= $parameterCount;
    }

    protected function normalizeArgumentName(string $argumentName): string
    {
        return strtolower(str_replace('_', '', $argumentName));
    }

    protected function reflectCallable(mixed $callable): ReflectionFunctionAbstract
    {
        if (is_string($callable)) {
            $callable = $this->splitStaticMethodString($callable);
        }

        if (is_array($callable)) {
            return new ReflectionMethod($callable[0], $callable[1]);
        }

        return new ReflectionFunction(Closure::fromCallable($callable));
    }

    protected function findApplicationBoundCallable(mixed $callable, Environment $applicationEnvironment, Environment $sandboxEnvironment): ?Closure
    {
        if ($callable instanceof Closure) {
            return $this->findApplicationBoundClosure($callable);
        }

        if (is_string($callable)) {
            $callable = $this->splitStaticMethodString($callable);
        }

        if (!is_array($callable)) {
            return null;
        }

        [$classOrObject, $method] = $callable;

        if ($classOrObject instanceof ExtensionInterface) {
            return static fn (...$arguments) => $classOrObject->$method(...$arguments);
        }

        if (!is_string($classOrObject) || !class_exists($classOrObject) || is_callable($callable) || $this->canLoadRuntime($sandboxEnvironment, $classOrObject)) {
            return null;
        }

        return static fn (...$arguments) => $applicationEnvironment->getRuntime($classOrObject)->$method(...$arguments);
    }

    /**
     * @return array<string>|string
     */
    protected function splitStaticMethodString(string $callable): array|string
    {
        $separatorPosition = strpos($callable, static::STATIC_METHOD_SEPARATOR);

        if ($separatorPosition === false) {
            return $callable;
        }

        return [substr($callable, 0, $separatorPosition), substr($callable, $separatorPosition + strlen(static::STATIC_METHOD_SEPARATOR))];
    }

    protected function findApplicationBoundClosure(Closure $closure): ?Closure
    {
        $reflectionFunction = new ReflectionFunction($closure);

        if (str_contains($reflectionFunction->getName(), static::ANONYMOUS_CLOSURE_NAME) || !$reflectionFunction->getClosureThis() instanceof ExtensionInterface) {
            return null;
        }

        return static fn (...$arguments) => $closure(...$arguments);
    }

    /**
     * @param class-string $runtimeClass
     */
    protected function canLoadRuntime(Environment $environment, string $runtimeClass): bool
    {
        try {
            $environment->getRuntime($runtimeClass);
        } catch (RuntimeError) {
            return false;
        }

        return true;
    }
}
