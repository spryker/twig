<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Loader\LoaderInterface;
use Twig\Sandbox\SecurityError;
use Twig\Source;

/**
 * Loads the templates of the application loader whose names the security policy allows, so untrusted content can
 * include only templates with an allowed extension inside the template paths. Every other name throws a security
 * error, not a loader error: `include()` and `source()` catch loader errors to ignore missing templates, and
 * `include()` skips a name of a list that does not exist. The cache key is prefixed with the fingerprint of the
 * restrictions, so a template compiled for the sandbox never shares a cache entry with the same template compiled for
 * the application or for other restrictions.
 */
class TwigSandboxLoader implements LoaderInterface
{
    protected const string CACHE_KEY_PATTERN = 'sandbox:%s:%s';

    public function __construct(
        protected LoaderInterface $applicationLoader,
        protected TwigSandboxSecurityPolicyInterface $twigSandboxSecurityPolicy
    ) {
    }

    public function getSourceContext(string $name): Source
    {
        $this->assertTemplateNameAllowed($name);

        return $this->applicationLoader->getSourceContext($name);
    }

    public function getCacheKey(string $name): string
    {
        $this->assertTemplateNameAllowed($name);

        return sprintf(
            static::CACHE_KEY_PATTERN,
            $this->twigSandboxSecurityPolicy->getCacheKeyFingerprint(),
            $this->applicationLoader->getCacheKey($name),
        );
    }

    public function isFresh(string $name, int $time): bool
    {
        $this->assertTemplateNameAllowed($name);

        return $this->applicationLoader->isFresh($name, $time);
    }

    public function exists(string $name): bool
    {
        $this->assertTemplateNameAllowed($name);

        return $this->applicationLoader->exists($name);
    }

    /**
     * @throws \Twig\Sandbox\SecurityError
     */
    protected function assertTemplateNameAllowed(string $name): void
    {
        if ($this->twigSandboxSecurityPolicy->isTemplateNameAllowed($name)) {
            return;
        }

        throw new SecurityError(sprintf('Template "%s" is not allowed in the sandbox.', $name));
    }
}
