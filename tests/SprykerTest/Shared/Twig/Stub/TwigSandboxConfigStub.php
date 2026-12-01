<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

use Spryker\Shared\Kernel\AbstractBundleConfig;

class TwigSandboxConfigStub extends AbstractBundleConfig
{
    /**
     * @param array<string> $restrictedTags
     * @param array<string> $restrictedFilters
     * @param array<string> $restrictedFunctions
     * @param array<string> $allowedMethodClasses
     * @param array<string> $restrictedMethodPrefixes
     * @param array<string> $restrictedTests
     * @param array<string> $allowedTemplateExtensions
     */
    public function __construct(
        protected array $restrictedTags,
        protected array $restrictedFilters,
        protected array $restrictedFunctions,
        protected array $allowedMethodClasses,
        protected array $restrictedMethodPrefixes,
        protected array $restrictedTests = [],
        protected array $allowedTemplateExtensions = []
    ) {
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxRestrictedTags(): array
    {
        return $this->restrictedTags;
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxRestrictedFilters(): array
    {
        return $this->restrictedFilters;
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxRestrictedFunctions(): array
    {
        return $this->restrictedFunctions;
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxRestrictedTests(): array
    {
        return $this->restrictedTests;
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxAllowedMethodClasses(): array
    {
        return $this->allowedMethodClasses;
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxRestrictedMethodPrefixes(): array
    {
        return $this->restrictedMethodPrefixes;
    }

    /**
     * @return array<string>
     */
    public function getTwigSandboxAllowedTemplateExtensions(): array
    {
        return $this->allowedTemplateExtensions;
    }
}
