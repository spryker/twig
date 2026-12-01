<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Environment;

interface TwigSandboxRestrictedCallableExpanderInterface
{
    /**
     * @param array<string> $filterNames
     * @param array<string> $functionNames
     * @param array<string> $testNames
     */
    public function expand(Environment $sandboxEnvironment, array $filterNames, array $functionNames, array $testNames): Environment;
}
