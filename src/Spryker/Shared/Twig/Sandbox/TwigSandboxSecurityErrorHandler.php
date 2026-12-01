<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Spryker\Shared\Log\LoggerTrait;
use Spryker\Shared\Twig\TwigConfig;
use Twig\Error\RuntimeError;
use Twig\Sandbox\SecurityError;

/**
 * Decides what a security error of the sandbox renders. In debug mode of the environment, the error is thrown, so a
 * developer sees the restricted call. Otherwise the error is logged as a warning, and `ACCESS RESTRICTED` is
 * rendered instead of the restricted content.
 *
 * Twig throws a runtime error, not a security error, when a filter or an operator gets a callable that is not an
 * arrow function in the sandbox, such as `map('system')`. The handler handles that runtime error as a security error
 * and throws every other runtime error.
 *
 * The sandbox environment provides it as a runtime, so the compiled templates reach it.
 */
class TwigSandboxSecurityErrorHandler implements TwigSandboxSecurityErrorHandlerInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE = 'The Twig sandbox rendered "%s" instead of restricted content: %s';

    protected const string LOG_CONTEXT_EXCEPTION = 'exception';

    /**
     * @uses \Twig\Extension\CoreExtension::checkArrow()
     */
    protected const string PATTERN_SANDBOX_RUNTIME_ERROR_MESSAGE = '/^The callable passed to the "[^"]+" (filter|operator) must be a Closure in sandbox mode\.$/';

    /**
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Sandbox\SecurityError
     */
    public function handleError(SecurityError|RuntimeError $error, bool $isDebug): string
    {
        $securityError = $this->getSecurityError($error);

        if ($isDebug) {
            throw $securityError;
        }

        $this->getLogger()->warning(
            sprintf(static::LOG_MESSAGE, TwigConfig::SANDBOX_ACCESS_RESTRICTED_OUTPUT, $securityError->getMessage()),
            [static::LOG_CONTEXT_EXCEPTION => $securityError],
        );

        return TwigConfig::SANDBOX_ACCESS_RESTRICTED_OUTPUT;
    }

    /**
     * @throws \Twig\Error\RuntimeError
     */
    protected function getSecurityError(SecurityError|RuntimeError $error): SecurityError
    {
        if ($error instanceof SecurityError) {
            return $error;
        }

        if (preg_match(static::PATTERN_SANDBOX_RUNTIME_ERROR_MESSAGE, $error->getRawMessage()) !== 1) {
            throw $error;
        }

        return new SecurityError($error->getRawMessage(), $error->getTemplateLine(), $error->getSourceContext(), $error);
    }
}
