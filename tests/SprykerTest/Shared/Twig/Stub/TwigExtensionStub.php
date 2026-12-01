<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class TwigExtensionStub extends AbstractExtension
{
    /**
     * @return array<\Twig\TwigFilter>
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('extensionFilter', [$this, 'decorate']),
            new TwigFilter('firstClassCallableFilter', $this->decorate(...)),
            new TwigFilter('runtimeFilter', [TwigRuntimeStub::class, 'decorate']),
            new TwigFilter('extensionFormat', [$this, 'format']),
            new TwigFilter('firstClassCallableFormat', $this->format(...)),
            new TwigFilter('runtimeFormat', [TwigRuntimeStub::class, 'format']),
        ];
    }

    /**
     * @return array<\Twig\TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('extensionFunction', [$this, 'decorate']),
            new TwigFunction('extensionFormatFunction', [$this, 'format']),
            new TwigFunction('variadicArrayFunction', [$this, 'joinArrayValues'], ['needs_environment' => true, 'is_variadic' => true]),
            new TwigFunction('variadicFunction', [$this, 'joinVariadicValues'], ['needs_environment' => true, 'is_variadic' => true]),
        ];
    }

    public function decorate(string $value): string
    {
        return sprintf('extension:%s', $value);
    }

    public function format(string $value, string $prefix = 'default', string $timeZone = 'UTC'): string
    {
        return sprintf('%s:%s:%s', $prefix, $value, $timeZone);
    }

    /**
     * @param array<int|string, string> $values
     */
    public function joinArrayValues(Environment $environment, string $name, array $values = []): string
    {
        return sprintf('%s:%s', $name, implode(',', $values));
    }

    public function joinVariadicValues(Environment $environment, string ...$values): string
    {
        return implode(',', $values);
    }
}
