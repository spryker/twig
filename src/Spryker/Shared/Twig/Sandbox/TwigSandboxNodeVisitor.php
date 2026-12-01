<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Twig\Environment;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Wraps every output expression in a `TwigSandboxPrintNode`. It runs after the visitors of the sandbox and the
 * escaper, so it wraps the expression as they changed it.
 */
class TwigSandboxNodeVisitor implements NodeVisitorInterface
{
    protected const int PRIORITY = 255;

    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function leaveNode(Node $node, Environment $env): ?Node
    {
        if (!$node instanceof PrintNode) {
            return $node;
        }

        return new TwigSandboxPrintNode($node);
    }

    public function getPriority(): int
    {
        return static::PRIORITY;
    }
}
