<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Twig\Sandbox;

use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ControllerReference;

/**
 * Accepts the fragments of `render()` that stay inside the application, rendered with the inline strategy: a relative
 * URL, which has no scheme, host, port or user, such as `/en/cart`, `/en/my_page`, `/en/page.html` or `/`, or a
 * controller reference made of `/`-separated names of letters, digits and hyphens, such as `/module/controller/action`.
 * A `service::method` controller reference would be resolved to any container service.
 *
 * No query parameter, controller attribute or controller query parameter may start with an underscore: the fragment
 * path, `/_fragment` by default, turns the `_path` query parameter of a sub-request into request attributes,
 * `_controller` included, without a signature check. The query parameters are read with `Request::create()`, the way
 * the inline strategy creates the sub-request, which decodes HTML entities, so `?x=1&amp;_path=` is rejected as well.
 *
 * As a second line of defense, no decoded path segment may start with an underscore, such as `/_fragment` or
 * `/_profiler`, and the path may not contain a script name, such as `index.php`, where `.php` is followed by `/`, `_`
 * or the end of the path. Symfony routes a sub-request by its path info, which it gets by stripping a base URL that
 * matches the script name or the directory of the application, so `/index.php/_fragment` reaches `/_fragment`, and
 * any segment can start the path info.
 */
class TwigSandboxFragmentValidator implements TwigSandboxFragmentValidatorInterface
{
    protected const string OPTION_STRATEGY = 'strategy';

    protected const string OPTION_IGNORE_ERRORS = 'ignore_errors';

    protected const string STRATEGY_INLINE = 'inline';

    protected const array ALLOWED_OPTIONS = [self::OPTION_STRATEGY, self::OPTION_IGNORE_ERRORS];

    protected const string URI_PART_PATH = 'path';

    protected const string URI_PART_QUERY = 'query';

    protected const string URI_PART_FRAGMENT = 'fragment';

    protected const array ALLOWED_URI_PARTS = [self::URI_PART_PATH, self::URI_PART_QUERY, self::URI_PART_FRAGMENT];

    /**
     * Symfony reserves attribute names starting with an underscore, for example `_controller` and `_path`.
     */
    protected const string RESERVED_NAME_PREFIX = '_';

    protected const string PATH_SEPARATOR = '/';

    protected const string PATTERN_SCRIPT_NAME = '#\.php(/|_|$)#i';

    protected const string CONTROLLER_PATTERN = '#^(/[A-Za-z0-9]+(-[A-Za-z0-9]+)*){1,}$#D';

    /**
     * @param array<string, mixed> $options
     */
    public function isInternalFragment(string|ControllerReference $uri, array $options): bool
    {
        if (!$this->hasAllowedOptions($options)) {
            return false;
        }

        if ($uri instanceof ControllerReference) {
            return $this->isControllerActionReference($uri);
        }

        return $this->isRelativeUrl($uri);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function hasAllowedOptions(array $options): bool
    {
        if (array_diff(array_keys($options), static::ALLOWED_OPTIONS) !== []) {
            return false;
        }

        return ($options[static::OPTION_STRATEGY] ?? static::STRATEGY_INLINE) === static::STRATEGY_INLINE;
    }

    protected function isControllerActionReference(ControllerReference $controllerReference): bool
    {
        return preg_match(static::CONTROLLER_PATTERN, $controllerReference->controller) === 1
            && !$this->hasReservedName(array_keys($controllerReference->attributes))
            && !$this->hasReservedName(array_keys($controllerReference->query));
    }

    protected function isRelativeUrl(string $uri): bool
    {
        $uriParts = parse_url($uri);

        if ($uriParts === false || array_diff(array_keys($uriParts), static::ALLOWED_URI_PARTS) !== []) {
            return false;
        }

        if (!$this->isApplicationPath((string)($uriParts[static::URI_PART_PATH] ?? ''))) {
            return false;
        }

        return $this->hasSubRequestWithoutReservedQueryParameter($uri);
    }

    protected function isApplicationPath(string $path): bool
    {
        $decodedPath = rawurldecode($path);

        return !str_starts_with($decodedPath, static::RESERVED_NAME_PREFIX)
            && !str_contains($decodedPath, static::PATH_SEPARATOR . static::RESERVED_NAME_PREFIX)
            && preg_match(static::PATTERN_SCRIPT_NAME, $decodedPath) !== 1;
    }

    protected function hasSubRequestWithoutReservedQueryParameter(string $uri): bool
    {
        try {
            $subRequest = Request::create($uri);
        } catch (BadRequestException) {
            return false;
        }

        return !$this->hasReservedName($subRequest->query->keys());
    }

    /**
     * @param array<int|string> $names
     */
    protected function hasReservedName(array $names): bool
    {
        foreach ($names as $name) {
            if (str_starts_with((string)$name, static::RESERVED_NAME_PREFIX)) {
                return true;
            }
        }

        return false;
    }
}
