<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Error\RuntimeError;
use Twig\Sandbox\SecurityError;

interface TwigSandboxSecurityErrorHandlerInterface
{
    /**
     * Handles a security error, and a runtime error that the sandbox caused, and throws every other runtime error.
     *
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Sandbox\SecurityError
     */
    public function handleError(SecurityError|RuntimeError $error, bool $isDebug): string;
}
