<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

class TwigRuntimeStub
{
    public function decorate(string $value): string
    {
        return sprintf('runtime:%s', $value);
    }

    public function format(string $value, string $prefix = 'default', string $timeZone = 'UTC'): string
    {
        return sprintf('runtime:%s:%s:%s', $prefix, $value, $timeZone);
    }
}
