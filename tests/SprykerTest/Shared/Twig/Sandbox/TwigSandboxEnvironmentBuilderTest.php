<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Sandbox;

use Codeception\Test\Unit;
use Spryker\Shared\Twig\Exception\TwigSandboxNotSupportedException;
use Spryker\Shared\Twig\Extension\EnvironmentCoreExtension;
use SprykerTest\Shared\Twig\TwigSharedTester;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Shared
 * @group Twig
 * @group Sandbox
 * @group TwigSandboxEnvironmentBuilderTest
 * Add your own group annotations below this line
 */
class TwigSandboxEnvironmentBuilderTest extends Unit
{
    protected TwigSharedTester $tester;

    public function testGivenSameApplicationEnvironmentWhenBuildingTwiceThenSandboxEnvironmentIsReused(): void
    {
        // Arrange
        $twigSandboxEnvironmentBuilder = $this->tester->createTwigSandboxEnvironmentBuilder();
        $applicationEnvironment = $this->createApplicationEnvironment();

        // Act
        $firstSandboxEnvironment = $twigSandboxEnvironmentBuilder->build($applicationEnvironment);
        $secondSandboxEnvironment = $twigSandboxEnvironmentBuilder->build($applicationEnvironment);

        // Assert
        $this->assertSame($firstSandboxEnvironment, $secondSandboxEnvironment);
        $this->assertNotSame($applicationEnvironment, $firstSandboxEnvironment);
    }

    public function testGivenAnotherApplicationEnvironmentWhenBuildingThenAnotherSandboxEnvironmentIsBuilt(): void
    {
        // Arrange
        $twigSandboxEnvironmentBuilder = $this->tester->createTwigSandboxEnvironmentBuilder();

        // Act
        $firstSandboxEnvironment = $twigSandboxEnvironmentBuilder->build($this->createApplicationEnvironment());
        $secondSandboxEnvironment = $twigSandboxEnvironmentBuilder->build($this->createApplicationEnvironment());

        // Assert
        $this->assertNotSame($firstSandboxEnvironment, $secondSandboxEnvironment);
    }

    public function testGivenTwigVersionBelowMinimumWhenBuildingThenExceptionIsThrown(): void
    {
        // Arrange
        $twigSandboxEnvironmentBuilder = $this->tester->createTwigSandboxEnvironmentBuilderForTwigVersionId(32899);

        // Expect
        $this->expectException(TwigSandboxNotSupportedException::class);

        // Act
        $twigSandboxEnvironmentBuilder->build($this->createApplicationEnvironment());
    }

    public function testGivenMinimumTwigVersionWhenBuildingThenSandboxEnvironmentIsBuilt(): void
    {
        // Arrange
        $twigSandboxEnvironmentBuilder = $this->tester->createTwigSandboxEnvironmentBuilderForTwigVersionId(32900);
        $applicationEnvironment = $this->createApplicationEnvironment();

        // Act
        $sandboxEnvironment = $twigSandboxEnvironmentBuilder->build($applicationEnvironment);

        // Assert
        $this->assertNotSame($applicationEnvironment, $sandboxEnvironment);
    }

    protected function createApplicationEnvironment(): Environment
    {
        return (new EnvironmentCoreExtension())->extend(new Environment(new ArrayLoader()));
    }
}
