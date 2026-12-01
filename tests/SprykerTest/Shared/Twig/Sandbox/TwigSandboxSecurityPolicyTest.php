<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Sandbox;

use Codeception\Test\Unit;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityPolicy;
use Spryker\Shared\Twig\Sandbox\TwigSandboxSecurityPolicyInterface;
use SprykerTest\Shared\Twig\Stub\TwigSandboxConfigStub;
use Twig\Sandbox\SecurityNotAllowedTagError;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Shared
 * @group Twig
 * @group Sandbox
 * @group TwigSandboxSecurityPolicyTest
 * Add your own group annotations below this line
 */
class TwigSandboxSecurityPolicyTest extends Unit
{
    protected const array ALLOWED_TEMPLATE_EXTENSIONS = ['twig', 'html'];

    protected const int CONFIG_LIST_COUNT = 7;

    public function testGivenNameWithWildcardWhenCheckingFunctionThenEveryFunctionWithThePrefixIsRestricted(): void
    {
        // Arrange
        $twigSandboxSecurityPolicy = $this->createTwigSandboxSecurityPolicy([], ['render_*']);

        // Act
        $isRenderAllowed = $twigSandboxSecurityPolicy->isFunctionAllowed('render');
        $isRenderEsiAllowed = $twigSandboxSecurityPolicy->isFunctionAllowed('render_esi');
        $isPatternAllowed = $twigSandboxSecurityPolicy->isFunctionAllowed('render_*');

        // Assert
        $this->assertTrue($isRenderAllowed);
        $this->assertFalse($isRenderEsiAllowed);
        $this->assertFalse($isPatternAllowed);
    }

    /**
     * A `*` matches any characters, as in a dynamic Twig name, so the policy restricts the names that a restricted
     * dynamic callable of the sandbox matches.
     *
     * @dataProvider wildcardNameDataProvider
     */
    public function testGivenNameWithWildcardWhenCheckingFunctionThenEveryMatchingFunctionIsRestricted(
        string $restrictedName,
        string $functionName,
        bool $isExpectedAllowed
    ): void {
        // Arrange
        $twigSandboxSecurityPolicy = $this->createTwigSandboxSecurityPolicy([], [$restrictedName]);

        // Act
        $isAllowed = $twigSandboxSecurityPolicy->isFunctionAllowed($functionName);

        // Assert
        $this->assertSame($isExpectedAllowed, $isAllowed);
    }

    /**
     * @return array<string, array<string|bool>>
     */
    public static function wildcardNameDataProvider(): array
    {
        return [
            'wildcard inside a name' => ['a*b', 'axb', false],
            'empty match of a wildcard inside a name' => ['a*b', 'ab', false],
            'other name for a wildcard inside a name' => ['a*b', 'axc', true],
            'wildcard at the start of a name' => ['*suffix', 'xsuffix', false],
            'other name for a wildcard at the start of a name' => ['*suffix', 'suffixx', true],
            'wildcard at the end of a name' => ['widget*', 'widgetGlobal', false],
            'name without the prefix of a wildcard at the end' => ['widget*', 'findWidget', true],
            'special character next to a wildcard' => ['a.*', 'axb', true],
        ];
    }

    public function testGivenRestrictedConfigurationKeysWhenGettingAllowedKeysThenOnlyKeysThatAreNotRestrictedAreReturned(): void
    {
        // Arrange
        $twigSandboxSecurityPolicy = new TwigSandboxSecurityPolicy(
            new TwigSandboxConfigStub([], [], [], [], []),
            fn (array $configurationKeys): array => array_values(array_intersect($configurationKeys, ['feature:tab:group:secret'])),
        );

        // Act
        $allowedConfigurationKeys = $twigSandboxSecurityPolicy->getAllowedConfigurationKeys(['feature:tab:group:public', 'feature:tab:group:secret']);
        $isSecretKeyAllowed = $twigSandboxSecurityPolicy->isConfigurationKeyAllowed('feature:tab:group:secret');

        // Assert
        $this->assertSame(['feature:tab:group:public'], $allowedConfigurationKeys);
        $this->assertFalse($isSecretKeyAllowed);
    }

    public function testGivenNoRestrictedConfigurationKeyReaderWhenCheckingConfigurationKeyThenKeyIsAllowed(): void
    {
        // Arrange
        $twigSandboxSecurityPolicy = $this->createTwigSandboxSecurityPolicy([]);

        // Act
        $isConfigurationKeyAllowed = $twigSandboxSecurityPolicy->isConfigurationKeyAllowed('feature:tab:group:secret');

        // Assert
        $this->assertTrue($isConfigurationKeyAllowed);
    }

    public function testGivenRestrictedTagWhenCheckingSecurityThenTagErrorIsThrown(): void
    {
        // Arrange
        $twigSandboxSecurityPolicy = $this->createTwigSandboxSecurityPolicy([], [], ['include']);

        // Expect
        $this->expectException(SecurityNotAllowedTagError::class);

        // Act
        $twigSandboxSecurityPolicy->checkSecurity(['if', 'include'], [], []);
    }

    /**
     * @dataProvider templateNameDataProvider
     */
    public function testGivenTemplateNameWhenCheckingThenOnlyNamesWithAllowedExtensionsInsideTheTemplatePathsAreAllowed(
        string $templateName,
        bool $isExpectedAllowed
    ): void {
        // Arrange
        $twigSandboxSecurityPolicy = new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub([], [], [], [], [], [], static::ALLOWED_TEMPLATE_EXTENSIONS));

        // Act
        $isAllowed = $twigSandboxSecurityPolicy->isTemplateNameAllowed($templateName);

        // Assert
        $this->assertSame($isExpectedAllowed, $isAllowed);
    }

    /**
     * @return array<string, array<string|bool>>
     */
    public static function templateNameDataProvider(): array
    {
        return [
            'twig template' => ['@CmsBlock/template/footer.twig', true],
            'html template' => ['@CmsBlock/template/footer.html', true],
            'html twig template' => ['@CmsBlock/template/footer.html.twig', true],
            'extension in upper case' => ['@CmsBlock/template/footer.TWIG', true],
            'organization namespace' => ['@Spryker:CmsBlock/template/footer.twig', true],
            'template without a namespace' => ['template/footer.twig', true],
            'extension that is not allowed' => ['@CmsBlock/template/footer.php', false],
            'allowed extension inside the name' => ['@CmsBlock/template/footer.twig.php', false],
            'template without an extension' => ['@CmsBlock/template/footer', false],
            'empty name' => ['', false],
            'parent directory segment' => ['@CmsBlock/../../../config/footer.twig', false],
            'parent directory at the start' => ['../footer.twig', false],
            'two dots in a file name' => ['@CmsBlock/template/footer..twig', false],
            'absolute path' => ['/data/src/Pyz/footer.twig', false],
            'null byte' => ["@CmsBlock/template\0x/footer.twig", false],
            'control character' => ["@CmsBlock/template/foot\x1Fer.twig", false],
            'delete character' => ["@CmsBlock/template/foot\x7Fer.twig", false],
            'backslash' => ['@CmsBlock\\template\\footer.twig', false],
        ];
    }

    public function testGivenRestrictedConfigurationKeyReaderWhenCheckingKeysThenReaderIsAskedForTheCheckedKeysOnly(): void
    {
        // Arrange
        $requestedConfigurationKeys = [];
        $twigSandboxSecurityPolicy = new TwigSandboxSecurityPolicy(
            new TwigSandboxConfigStub([], [], [], [], []),
            function (array $configurationKeys) use (&$requestedConfigurationKeys): array {
                $requestedConfigurationKeys[] = $configurationKeys;

                return [];
            },
        );

        // Act
        $twigSandboxSecurityPolicy->isConfigurationKeyAllowed('feature:tab:group:public');
        $twigSandboxSecurityPolicy->getAllowedConfigurationKeys(['feature:tab:group:first', 'feature:tab:group:second']);
        $twigSandboxSecurityPolicy->getAllowedConfigurationKeys([]);

        // Assert
        $this->assertSame(
            [['feature:tab:group:public'], ['feature:tab:group:first', 'feature:tab:group:second']],
            $requestedConfigurationKeys,
        );
    }

    public function testGivenPoliciesWithSameRestrictionsWhenGettingCacheKeyFingerprintThenFingerprintsAreEqual(): void
    {
        // Arrange
        $configLists = array_fill(0, static::CONFIG_LIST_COUNT, ['name']);

        // Act
        $fingerprint = (new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub(...$configLists)))->getCacheKeyFingerprint();
        $sameFingerprint = (new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub(...$configLists)))->getCacheKeyFingerprint();

        // Assert
        $this->assertSame($fingerprint, $sameFingerprint);
    }

    /**
     * Every list of the config changes what Twig compiles into a template or checks when it loads one.
     *
     * @dataProvider configListPositionDataProvider
     */
    public function testGivenConfigWithOneOtherListWhenGettingCacheKeyFingerprintThenFingerprintDiffers(int $changedConfigListPosition): void
    {
        // Arrange
        $configLists = array_fill(0, static::CONFIG_LIST_COUNT, ['name']);
        $changedConfigLists = $configLists;
        $changedConfigLists[$changedConfigListPosition] = ['other-name'];

        // Act
        $fingerprint = (new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub(...$configLists)))->getCacheKeyFingerprint();
        $changedFingerprint = (new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub(...$changedConfigLists)))->getCacheKeyFingerprint();

        // Assert
        $this->assertNotSame($fingerprint, $changedFingerprint);
    }

    /**
     * The positions follow the constructor parameters of `TwigSandboxConfigStub`.
     *
     * @return array<string, array<int>>
     */
    public static function configListPositionDataProvider(): array
    {
        return [
            'restricted tags' => [0],
            'restricted filters' => [1],
            'restricted functions' => [2],
            'allowed method classes' => [3],
            'restricted method prefixes' => [4],
            'restricted tests' => [5],
            'allowed template extensions' => [6],
        ];
    }

    /**
     * @param array<string> $restrictedFilters
     * @param array<string> $restrictedFunctions
     * @param array<string> $restrictedTags
     * @param array<string> $restrictedTests
     */
    protected function createTwigSandboxSecurityPolicy(
        array $restrictedFilters,
        array $restrictedFunctions = [],
        array $restrictedTags = [],
        array $restrictedTests = []
    ): TwigSandboxSecurityPolicyInterface {
        return new TwigSandboxSecurityPolicy(new TwigSandboxConfigStub($restrictedTags, $restrictedFilters, $restrictedFunctions, [], [], $restrictedTests));
    }
}
