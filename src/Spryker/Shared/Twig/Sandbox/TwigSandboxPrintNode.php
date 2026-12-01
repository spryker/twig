<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Error\RuntimeError;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\Sandbox\SecurityError;

/**
 * Renders `ACCESS RESTRICTED` in place of an output expression, such as `{{ constant('PHP_VERSION') }}`, when the
 * expression calls a restricted filter, function, test or method, or passes a callable that is not an arrow function
 * to a filter or an operator, so the rest of the content is still rendered.
 * The security error handler decides what is rendered: in debug mode of the environment, the security error is thrown
 * instead, so a developer sees the restricted call, otherwise it is logged.
 */
#[YieldReady]
class TwigSandboxPrintNode extends Node
{
    protected const string NODE_PRINT = 'print';

    public function __construct(PrintNode $printNode)
    {
        parent::__construct([static::NODE_PRINT => $printNode], [], $printNode->getTemplateLine());
    }

    public function compile(Compiler $compiler): void
    {
        $compiler
            ->write("try {\n")
            ->indent()
            ->subcompile($this->getNode(static::NODE_PRINT))
            ->outdent()
            ->write(sprintf("} catch (\\%s|\\%s \$error) {\n", SecurityError::class, RuntimeError::class))
            ->indent()
            ->write('yield $this->env->getRuntime(')
            ->repr(TwigSandboxSecurityErrorHandlerInterface::class)
            ->raw(')->handleError($error, $this->env->isDebug());' . "\n")
            ->outdent()
            ->write("}\n");
    }
}
