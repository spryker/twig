<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

use Psr\Log\LoggerInterface;
use Spryker\Shared\Log\Config\LoggerConfigInterface;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityErrorHandler;

class TwigSandboxSecurityErrorHandlerStub extends TwigSandboxSecurityErrorHandler
{
    public function __construct(protected LoggerInterface $logger)
    {
    }

    protected function getLogger(?LoggerConfigInterface $loggerConfig = null): LoggerInterface
    {
        return $this->logger;
    }
}
