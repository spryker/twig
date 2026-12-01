<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Symfony\Component\HttpKernel\Controller\ControllerReference;

interface TwigSandboxFragmentValidatorInterface
{
    /**
     * @param array<string, mixed> $options
     */
    public function isInternalFragment(string|ControllerReference $uri, array $options): bool;
}
