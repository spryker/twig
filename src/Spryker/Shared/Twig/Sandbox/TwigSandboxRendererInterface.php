<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Environment;

interface TwigSandboxRendererInterface
{
    /**
     * @param array<string, mixed> $context
     */
    public function render(Environment $applicationEnvironment, string $template, array $context): string;
}
