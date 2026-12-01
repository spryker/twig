<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

interface TwigSandboxApplicationCallableBinderInterface
{
    public function bindFilter(TwigFilter $twigFilter, Environment $applicationEnvironment, Environment $sandboxEnvironment): TwigFilter;

    public function bindFunction(TwigFunction $twigFunction, Environment $applicationEnvironment, Environment $sandboxEnvironment): TwigFunction;
}
