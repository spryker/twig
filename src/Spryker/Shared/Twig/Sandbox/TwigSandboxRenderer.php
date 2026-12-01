<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Spryker\Shared\Twig\TwigConfig;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Sandbox\SecurityError;

/**
 * Renders `ACCESS RESTRICTED` instead of the whole content when the content uses a restricted tag, which Twig
 * checks when it loads the template, or a restricted call outside of an output expression, such as in a `set` tag.
 * In debug mode of the application environment, the security error is thrown instead, otherwise it is logged.
 *
 * The template name carries the fingerprint of the restrictions, so a template compiled before a restriction was
 * added is not reused.
 */
class TwigSandboxRenderer implements TwigSandboxRendererInterface
{
    protected const string TEMPLATE_NAME_PATTERN = '__sandbox_template__%s';

    public function __construct(
        protected TwigSandboxEnvironmentBuilderInterface $twigSandboxEnvironmentBuilder,
        protected TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function render(Environment $applicationEnvironment, string $template, array $context): string
    {
        unset($context[TwigConfig::GLOBAL_VARIABLE_NAME_APPLICATION]);

        $sandboxEnvironment = $this->twigSandboxEnvironmentBuilder->build($applicationEnvironment);

        try {
            return $sandboxEnvironment
                ->createTemplate($template, sprintf(static::TEMPLATE_NAME_PATTERN, $this->twigSandboxSecurityPolicy->getCacheKeyFingerprint()))
                ->render($context);
        } catch (SecurityError | RuntimeError $error) {
            return $sandboxEnvironment
                ->getRuntime(TwigSandboxSecurityErrorHandlerInterface::class)
                ->handleError($error, $sandboxEnvironment->isDebug());
        }
    }
}
