<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Closure;
use Spryker\Shared\Kernel\AbstractBundleConfig;
use Twig\Sandbox\SecurityNotAllowedTagError;
use Twig\Sandbox\SecurityPolicy;

/**
 * Restricts the tags, filters, functions and tests that the config lists, and allows every public method of
 * instances of the configured classes, for example transfer objects, except the methods whose name
 * starts with a restricted prefix, for example their writers. Every other method and property call is
 * checked by a strict `\Twig\Sandbox\SecurityPolicy` (a final class) that allows none.
 *
 * Only tags are checked when a template is loaded. The sandbox environment replaces the restricted filters,
 * functions and tests with callables that throw a security error when they are called, so a restricted call
 * fails its own output expression instead of the whole template.
 *
 * The given reader returns the restricted configuration keys, for example the keys of secret settings, among the keys
 * that the content reads, so only those keys are looked up. Without a reader, every configuration key is allowed.
 *
 * The config is the module config of the module that renders the content. It provides
 * `getTwigSandboxRestrictedTags()`, `getTwigSandboxRestrictedFilters()`, `getTwigSandboxRestrictedFunctions()`,
 * `getTwigSandboxRestrictedTests()`, `getTwigSandboxAllowedMethodClasses()`, `getTwigSandboxRestrictedMethodPrefixes()`
 * and `getTwigSandboxAllowedTemplateExtensions()`. Each of them is called in one method of the policy.
 */
class TwigSandboxSecurityPolicy implements TwigSandboxSecurityPolicyInterface
{
    protected const string NAME_PATTERN_WILDCARD = '*';

    protected const string TEMPLATE_PATH_ROOT = '/';

    protected const string TEMPLATE_PATH_PARENT_DIRECTORY = '..';

    protected const string CACHE_KEY_FINGERPRINT_ALGORITHM = 'xxh128';

    protected const string PATTERN_TEMPLATE_NAME_NOT_ALLOWED_CHARACTER = '/[\x00-\x1F\x7F\\\\]/';

    protected const string PATTERN_WILDCARD_NAME = '#^%s$#';

    protected const string PATTERN_DELIMITER = '#';

    protected const string PATTERN_ANY_CHARACTERS = '.*';

    protected SecurityPolicy $securityPolicy;

    protected ?string $cacheKeyFingerprint = null;

    /**
     * @param (\Closure(array<string>): array<string>)|null $restrictedConfigurationKeyReader
     */
    public function __construct(
        protected AbstractBundleConfig $twigSandboxConfig,
        protected ?Closure $restrictedConfigurationKeyReader = null
    ) {
        $this->securityPolicy = new SecurityPolicy();

        if (method_exists($this->securityPolicy, 'setStrict')) {
            $this->securityPolicy->setStrict(true);
        }
    }

    /**
     * @param array<string> $tags
     * @param array<string> $filters
     * @param array<string> $functions
     * @param array<string> $tests
     *
     * @throws \Twig\Sandbox\SecurityNotAllowedTagError
     */
    public function checkSecurity($tags, $filters, $functions, array $tests = []): void
    {
        foreach ($tags as $tag) {
            if ($this->isRestrictedName($tag, $this->getRestrictedTags())) {
                throw new SecurityNotAllowedTagError(sprintf('Tag "%s" is not allowed.', $tag), $tag);
            }
        }
    }

    /**
     * @param object $obj
     * @param string $method
     */
    public function checkMethodAllowed($obj, $method): void
    {
        if ($this->isInstanceOfAllowedMethodClass($obj) && !$this->hasRestrictedMethodPrefix(strtolower($method))) {
            return;
        }

        $this->securityPolicy->checkMethodAllowed($obj, $method);
    }

    /**
     * @param object $obj
     * @param string $property
     */
    public function checkPropertyAllowed($obj, $property): void
    {
        $this->securityPolicy->checkPropertyAllowed($obj, $property);
    }

    public function isFilterAllowed(string $filterName): bool
    {
        return !$this->isRestrictedName($filterName, $this->getRestrictedFilterNames());
    }

    public function isFunctionAllowed(string $functionName): bool
    {
        return !$this->isRestrictedName($functionName, $this->getRestrictedFunctionNames());
    }

    public function isTestAllowed(string $testName): bool
    {
        return !$this->isRestrictedName($testName, $this->getRestrictedTestNames());
    }

    /**
     * @return array<string>
     */
    public function getRestrictedFilterNames(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxRestrictedFilters();
    }

    /**
     * @return array<string>
     */
    public function getRestrictedFunctionNames(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxRestrictedFunctions();
    }

    /**
     * @return array<string>
     */
    public function getRestrictedTestNames(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxRestrictedTests();
    }

    public function isConfigurationKeyAllowed(string $configurationKey): bool
    {
        return $this->getAllowedConfigurationKeys([$configurationKey]) === [$configurationKey];
    }

    /**
     * @param array<string> $configurationKeys
     *
     * @return array<string>
     */
    public function getAllowedConfigurationKeys(array $configurationKeys): array
    {
        if ($this->restrictedConfigurationKeyReader === null || $configurationKeys === []) {
            return $configurationKeys;
        }

        return array_values(array_diff($configurationKeys, ($this->restrictedConfigurationKeyReader)($configurationKeys)));
    }

    public function getCacheKeyFingerprint(): string
    {
        if ($this->cacheKeyFingerprint !== null) {
            return $this->cacheKeyFingerprint;
        }

        $this->cacheKeyFingerprint = hash(static::CACHE_KEY_FINGERPRINT_ALGORITHM, serialize([
            $this->getRestrictedTags(),
            $this->getRestrictedFilterNames(),
            $this->getRestrictedFunctionNames(),
            $this->getRestrictedTestNames(),
            $this->getAllowedMethodClasses(),
            $this->getRestrictedMethodPrefixes(),
            $this->getAllowedTemplateExtensions(),
        ]));

        return $this->cacheKeyFingerprint;
    }

    public function isTemplateNameAllowed(string $templateName): bool
    {
        if (
            str_starts_with($templateName, static::TEMPLATE_PATH_ROOT)
            || str_contains($templateName, static::TEMPLATE_PATH_PARENT_DIRECTORY)
            || preg_match(static::PATTERN_TEMPLATE_NAME_NOT_ALLOWED_CHARACTER, $templateName) === 1
        ) {
            return false;
        }

        $templateExtension = strtolower(pathinfo($templateName, PATHINFO_EXTENSION));

        return in_array($templateExtension, array_map('strtolower', $this->getAllowedTemplateExtensions()), true);
    }

    /**
     * @return array<string>
     */
    protected function getRestrictedTags(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxRestrictedTags();
    }

    /**
     * @return array<string>
     */
    protected function getAllowedMethodClasses(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxAllowedMethodClasses();
    }

    /**
     * @return array<string>
     */
    protected function getRestrictedMethodPrefixes(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxRestrictedMethodPrefixes();
    }

    /**
     * @return array<string>
     */
    protected function getAllowedTemplateExtensions(): array
    {
        return $this->twigSandboxConfig->getTwigSandboxAllowedTemplateExtensions();
    }

    /**
     * @param array<string> $restrictedNames
     */
    protected function isRestrictedName(string $name, array $restrictedNames): bool
    {
        foreach ($restrictedNames as $restrictedName) {
            if ($name === $restrictedName || $this->matchesWildcardName($name, $restrictedName)) {
                return true;
            }
        }

        return false;
    }

    protected function matchesWildcardName(string $name, string $restrictedName): bool
    {
        if (!str_contains($restrictedName, static::NAME_PATTERN_WILDCARD)) {
            return false;
        }

        $wildcardPattern = str_replace(
            preg_quote(static::NAME_PATTERN_WILDCARD, static::PATTERN_DELIMITER),
            static::PATTERN_ANY_CHARACTERS,
            preg_quote($restrictedName, static::PATTERN_DELIMITER),
        );

        return preg_match(sprintf(static::PATTERN_WILDCARD_NAME, $wildcardPattern), $name) === 1;
    }

    protected function isInstanceOfAllowedMethodClass(object $object): bool
    {
        foreach ($this->getAllowedMethodClasses() as $className) {
            if ($object instanceof $className) {
                return true;
            }
        }

        return false;
    }

    protected function hasRestrictedMethodPrefix(string $method): bool
    {
        foreach ($this->getRestrictedMethodPrefixes() as $restrictedMethodPrefix) {
            if (str_starts_with($method, strtolower($restrictedMethodPrefix))) {
                return true;
            }
        }

        return false;
    }
}
