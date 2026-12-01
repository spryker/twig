<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Sandbox\SecurityPolicyInterface;

interface TwigSandboxSecurityPolicyInterface extends SecurityPolicyInterface
{
    public function isFilterAllowed(string $filterName): bool;

    public function isFunctionAllowed(string $functionName): bool;

    public function isTestAllowed(string $testName): bool;

    /**
     * @return array<string>
     */
    public function getRestrictedFilterNames(): array;

    /**
     * @return array<string>
     */
    public function getRestrictedFunctionNames(): array;

    /**
     * @return array<string>
     */
    public function getRestrictedTestNames(): array;

    public function isTemplateNameAllowed(string $templateName): bool;

    public function isConfigurationKeyAllowed(string $configurationKey): bool;

    /**
     * @param array<string> $configurationKeys
     *
     * @return array<string>
     */
    public function getAllowedConfigurationKeys(array $configurationKeys): array;

    /**
     * Returns a hash of the restrictions, which Twig compiles into a template, so a template compiled for other
     * restrictions is not reused.
     */
    public function getCacheKeyFingerprint(): string;
}
