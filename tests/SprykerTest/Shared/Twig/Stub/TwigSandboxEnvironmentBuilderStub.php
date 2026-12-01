<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

use Spryker\Shared\Twig\Sandbox\TwigSandboxApplicationCallableBinderInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxEnvironmentBuilder;
use Spryker\Shared\Twig\Sandbox\TwigSandboxFunctionGuardInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxRestrictedCallableExpanderInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityErrorHandlerInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityPolicyInterface;
use Twig\NodeVisitor\NodeVisitorInterface;

class TwigSandboxEnvironmentBuilderStub extends TwigSandboxEnvironmentBuilder
{
    public function __construct(
        TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy,
        TwigSandboxFunctionGuardInterface $twigSandboxFunctionGuard,
        TwigSandboxRestrictedCallableExpanderInterface $twigSandboxRestrictedCallableExpander,
        TwigSandboxApplicationCallableBinderInterface $twigSandboxApplicationCallableBinder,
        TwigSandboxSecurityErrorHandlerInterface $twigSandboxSecurityErrorHandler,
        NodeVisitorInterface $twigSandboxNodeVisitor,
        protected int $twigVersionId
    ) {
        parent::__construct(
            $twigSandboxSecurityPolicy,
            $twigSandboxFunctionGuard,
            $twigSandboxRestrictedCallableExpander,
            $twigSandboxApplicationCallableBinder,
            $twigSandboxSecurityErrorHandler,
            $twigSandboxNodeVisitor,
        );
    }

    protected function getTwigVersionId(): int
    {
        return $this->twigVersionId;
    }
}
