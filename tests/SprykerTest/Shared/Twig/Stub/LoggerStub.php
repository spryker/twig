<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

use Psr\Log\AbstractLogger;
use Stringable;

class LoggerStub extends AbstractLogger
{
    /**
     * @var array<array{level: mixed, message: string}>
     */
    protected array $records = [];

    /**
     * @param mixed $level
     * @param \Stringable|string $message
     * @param array<string, mixed> $context
     */
    public function log($level, Stringable|string $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => (string)$message];
    }

    /**
     * @return array<array{level: mixed, message: string}>
     */
    public function getRecords(): array
    {
        return $this->records;
    }
}
