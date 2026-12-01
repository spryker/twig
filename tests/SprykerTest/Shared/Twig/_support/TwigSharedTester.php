<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig;

use Codeception\Actor;
use Psr\Log\LoggerInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxApplicationCallableBinder;
use Spryker\Shared\Twig\Sandbox\TwigSandboxEnvironmentBuilder;
use Spryker\Shared\Twig\Sandbox\TwigSandboxEnvironmentBuilderInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxFragmentValidator;
use Spryker\Shared\Twig\Sandbox\TwigSandboxFunctionGuard;
use Spryker\Shared\Twig\Sandbox\TwigSandboxNodeVisitor;
use Spryker\Shared\Twig\Sandbox\TwigSandboxRenderer;
use Spryker\Shared\Twig\Sandbox\TwigSandboxRendererInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxRestrictedCallableExpander;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityPolicy;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityPolicyInterface;
use SprykerTest\Shared\Twig\Stub\LoggerStub;
use SprykerTest\Shared\Twig\Stub\TwigSandboxConfigStub;
use SprykerTest\Shared\Twig\Stub\TwigSandboxEnvironmentBuilderStub;
use SprykerTest\Shared\Twig\Stub\TwigSandboxSecurityErrorHandlerStub;
use Throwable;
use Twig\Environment;
use Twig\Loader\LoaderInterface;

/**
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method \Codeception\Lib\Friend haveFriend($name, $actorClass = null)
 *
 * @SuppressWarnings(PHPMD)
 */
class TwigSharedTester extends Actor
{
    use _generated\TwigSharedTesterActions;

    public function createTwigEnvironment(?LoaderInterface $loader = null): Environment
    {
        return new Environment($loader);
    }

    public function findRenderError(TwigSandboxRendererInterface $twigSandboxRenderer, Environment $applicationEnvironment, string $template): ?Throwable
    {
        try {
            $twigSandboxRenderer->render($applicationEnvironment, $template, []);
        } catch (Throwable $throwable) {
            return $throwable;
        }

        return null;
    }

    /**
     * @param array<string> $restrictedTags
     * @param array<string> $restrictedFilters
     * @param array<string> $restrictedFunctions
     * @param array<string> $allowedMethodClasses
     * @param array<string> $restrictedMethodPrefixes
     * @param array<string> $restrictedTests
     * @param array<string> $allowedTemplateExtensions
     * @param array<string> $restrictedConfigurationKeys
     */
    public function createTwigSandboxRenderer(
        array $restrictedTags = [],
        array $restrictedFilters = [],
        array $restrictedFunctions = [],
        array $allowedMethodClasses = [],
        array $restrictedMethodPrefixes = [],
        array $restrictedTests = [],
        array $allowedTemplateExtensions = [],
        array $restrictedConfigurationKeys = [],
        ?LoggerInterface $logger = null
    ): TwigSandboxRendererInterface {
        $twigSandboxSecurityPolicy = $this->createTwigSandboxSecurityPolicy(
            $restrictedTags,
            $restrictedFilters,
            $restrictedFunctions,
            $allowedMethodClasses,
            $restrictedMethodPrefixes,
            $restrictedTests,
            $allowedTemplateExtensions,
            $restrictedConfigurationKeys,
        );

        return new TwigSandboxRenderer(
            $this->createTwigSandboxEnvironmentBuilderForSecurityPolicy($twigSandboxSecurityPolicy, $logger),
            $twigSandboxSecurityPolicy,
        );
    }

    /**
     * @param array<string> $restrictedTags
     * @param array<string> $restrictedFilters
     * @param array<string> $restrictedFunctions
     * @param array<string> $allowedMethodClasses
     * @param array<string> $restrictedMethodPrefixes
     * @param array<string> $restrictedTests
     * @param array<string> $allowedTemplateExtensions
     * @param array<string> $restrictedConfigurationKeys
     */
    public function createTwigSandboxEnvironmentBuilder(
        array $restrictedTags = [],
        array $restrictedFilters = [],
        array $restrictedFunctions = [],
        array $allowedMethodClasses = [],
        array $restrictedMethodPrefixes = [],
        array $restrictedTests = [],
        array $allowedTemplateExtensions = [],
        array $restrictedConfigurationKeys = [],
        ?LoggerInterface $logger = null
    ): TwigSandboxEnvironmentBuilderInterface {
        return $this->createTwigSandboxEnvironmentBuilderForSecurityPolicy(
            $this->createTwigSandboxSecurityPolicy(
                $restrictedTags,
                $restrictedFilters,
                $restrictedFunctions,
                $allowedMethodClasses,
                $restrictedMethodPrefixes,
                $restrictedTests,
                $allowedTemplateExtensions,
                $restrictedConfigurationKeys,
            ),
            $logger,
        );
    }

    /**
     * @param array<string> $restrictedTags
     * @param array<string> $restrictedFilters
     * @param array<string> $restrictedFunctions
     * @param array<string> $allowedMethodClasses
     * @param array<string> $restrictedMethodPrefixes
     * @param array<string> $restrictedTests
     * @param array<string> $allowedTemplateExtensions
     * @param array<string> $restrictedConfigurationKeys
     */
    public function createTwigSandboxSecurityPolicy(
        array $restrictedTags = [],
        array $restrictedFilters = [],
        array $restrictedFunctions = [],
        array $allowedMethodClasses = [],
        array $restrictedMethodPrefixes = [],
        array $restrictedTests = [],
        array $allowedTemplateExtensions = [],
        array $restrictedConfigurationKeys = []
    ): TwigSandboxSecurityPolicyInterface {
        return new TwigSandboxSecurityPolicy(
            new TwigSandboxConfigStub(
                $restrictedTags,
                $restrictedFilters,
                $restrictedFunctions,
                $allowedMethodClasses,
                $restrictedMethodPrefixes,
                $restrictedTests,
                $allowedTemplateExtensions,
            ),
            fn (array $configurationKeys): array => array_values(array_intersect($configurationKeys, $restrictedConfigurationKeys)),
        );
    }

    protected function createTwigSandboxEnvironmentBuilderForSecurityPolicy(
        TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy,
        ?LoggerInterface $logger
    ): TwigSandboxEnvironmentBuilderInterface {
        return new TwigSandboxEnvironmentBuilder(
            $twigSandboxSecurityPolicy,
            new TwigSandboxFunctionGuard($twigSandboxSecurityPolicy, new TwigSandboxFragmentValidator()),
            new TwigSandboxRestrictedCallableExpander($twigSandboxSecurityPolicy),
            new TwigSandboxApplicationCallableBinder(),
            new TwigSandboxSecurityErrorHandlerStub($logger ?? new LoggerStub()),
            new TwigSandboxNodeVisitor(),
        );
    }

    public function createTwigSandboxEnvironmentBuilderForTwigVersionId(int $twigVersionId): TwigSandboxEnvironmentBuilderInterface
    {
        $twigSandboxSecurityPolicy = new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub([], [], [], [], []));

        return new TwigSandboxEnvironmentBuilderStub(
            $twigSandboxSecurityPolicy,
            new TwigSandboxFunctionGuard($twigSandboxSecurityPolicy, new TwigSandboxFragmentValidator()),
            new TwigSandboxRestrictedCallableExpander($twigSandboxSecurityPolicy),
            new TwigSandboxApplicationCallableBinder(),
            new TwigSandboxSecurityErrorHandlerStub(new LoggerStub()),
            new TwigSandboxNodeVisitor(),
            $twigVersionId,
        );
    }
}
