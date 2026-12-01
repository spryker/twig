<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Stub;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ControllerReference;
use Symfony\Component\HttpKernel\Fragment\FragmentRendererInterface;

class FragmentRendererStub implements FragmentRendererInterface
{
    protected const string NAME = 'inline';

    /**
     * @param array<string, mixed> $options
     */
    public function render(string|ControllerReference $uri, Request $request, array $options = []): Response
    {
        return new Response(sprintf('fragment:%s', is_string($uri) ? $uri : $uri->controller));
    }

    public function getName(): string
    {
        return static::NAME;
    }
}
