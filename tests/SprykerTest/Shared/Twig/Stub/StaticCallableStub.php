<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

class StaticCallableStub
{
    public static function toUpper(string $value): string
    {
        return strtoupper($value);
    }
}
