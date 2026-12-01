<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Twig\Sandbox;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\TwigConfigurationResponseTransfer;
use Psr\Log\LogLevel;
use RuntimeException;
use Spryker\Shared\Kernel\Transfer\AbstractTransfer;
use Spryker\Shared\Twig\Extension\EnvironmentCoreExtension;
use Spryker\Shared\Twig\Filter\FilterFactory;
use Spryker\Shared\Twig\Sandbox\TwigSandboxRendererInterface;
use Spryker\Shared\Twig\TwigConfig;
use SprykerTest\Shared\Twig\Stub\FragmentRendererStub;
use SprykerTest\Shared\Twig\Stub\LoggerStub;
use SprykerTest\Shared\Twig\Stub\TwigExtensionStub;
use SprykerTest\Shared\Twig\Stub\TwigRuntimeStub;
use SprykerTest\Shared\Twig\TwigSharedTester;
use Symfony\Bridge\Twig\Extension\HttpKernelExtension;
use Symfony\Bridge\Twig\Extension\HttpKernelRuntime;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Controller\ControllerReference;
use Symfony\Component\HttpKernel\Fragment\FragmentHandler;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Loader\ArrayLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\Sandbox\SecurityError;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Shared
 * @group Twig
 * @group Sandbox
 * @group TwigSandboxRendererTest
 * Add your own group annotations below this line
 */
class TwigSandboxRendererTest extends Unit
{
    protected const string THEME_NAME = 'sandbox-theme';

    protected const array RESTRICTED_TAGS = ['include', 'embed', 'extends', 'import', 'from', 'use'];

    protected const array RESTRICTED_FILTERS = ['secret', 'hidden_*', 'missing_filter'];

    protected const array RESTRICTED_FUNCTIONS = ['include_only', 'constant', 'getenv', 'render_*', 'enum*', 'missingFunction', 'chart*'];

    protected const array RESTRICTED_TESTS = ['constant', 'missing_test'];

    protected const array RESTRICTED_METHOD_PREFIXES = ['set', 'add', 'unset', 'fromArray', 'offsetSet', 'offsetUnset', 'unserialize', '__'];

    protected const array ALLOWED_TEMPLATE_EXTENSIONS = ['twig', 'html'];

    protected const string CONFIGURATION_KEY_PREFIX = 'feature:tab:group';

    protected const string CONFIGURATION_KEY_PUBLIC = 'feature:tab:group:public';

    protected const string CONFIGURATION_KEY_SECRET = 'feature:tab:group:secret';

    protected const array RESTRICTED_CONFIGURATION_KEYS = [self::CONFIGURATION_KEY_SECRET];

    protected const string ACCESS_RESTRICTED_EXPRESSION_TEMPLATE = 'before {{ %s }} after';

    protected const string ACCESS_RESTRICTED_EXPRESSION_OUTPUT = 'before ACCESS RESTRICTED after';

    protected const string ACCESS_RESTRICTED_OUTPUT = 'ACCESS RESTRICTED';

    /**
     * @var array<string, string>
     */
    protected const array APPLICATION_TEMPLATES = [
        'block.twig' => 'Hello {{ name }}',
        'block.html' => '<b>{{ name }}</b>',
        'restricted.twig' => "{{ constant('PHP_VERSION') }}",
        'restricted-set.twig' => "partial {% set version = constant('PHP_VERSION') %}{{ version }}",
        'block.php' => 'php {{ name }}',
        '../block.twig' => 'parent {{ name }}',
        '/block.twig' => 'absolute {{ name }}',
    ];

    protected TwigSharedTester $tester;

    protected ?string $cacheDirectory = null;

    protected function _after(): void
    {
        if ($this->cacheDirectory !== null) {
            (new Filesystem())->remove($this->cacheDirectory);
        }
    }

    public function testGivenTemplateWithoutRestrictedConstructsWhenRenderingThenCoreAndApplicationConstructsAreRendered(): void
    {
        // Arrange
        $template = "{% set separator = ' ' %}{% for name in names %}{{ name|upper }}{% endfor %}{{ separator }}{{ configuration.yvesThemeName }}{{ separator }}{{ 5|price }}{{ separator }}{{ 'X'|lower }}";
        $context = ['names' => ['a', 'b'], 'configuration' => (new TwigConfigurationResponseTransfer())->setYvesThemeName(static::THEME_NAME)];

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, $context);

        // Assert
        $this->assertSame(sprintf('AB %s EUR 5 x', static::THEME_NAME), $output);
    }

    /**
     * Twig throws a runtime error, not a security error, when a filter or an operator gets a function name instead of
     * an arrow function in the sandbox.
     *
     * @dataProvider nonClosureArrowExpressionDataProvider
     */
    public function testGivenNonClosureArrowWhenRenderingThenAccessRestrictedIsRenderedInItsPlace(string $expression): void
    {
        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), sprintf(static::ACCESS_RESTRICTED_EXPRESSION_TEMPLATE, $expression), []);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function nonClosureArrowExpressionDataProvider(): array
    {
        return [
            'map with a function name' => ["['a']|map('strtoupper')|join"],
            'sort with a function name' => ["['b', 'a']|sort('strcmp')|join"],
            'has some operator with a function name' => ["(['a'] has some 'is_string') ? 'yes' : 'no'"],
            'has every operator with a function name' => ["(['a'] has every 'is_string') ? 'yes' : 'no'"],
        ];
    }

    public function testGivenRuntimeErrorThatIsNotCausedByTheSandboxWhenRenderingThenRuntimeErrorIsThrown(): void
    {
        // Arrange
        $twigSandboxRenderer = $this->createTwigSandboxRenderer();

        // Expect
        $this->expectException(RuntimeError::class);

        // Act
        $twigSandboxRenderer->render($this->createApplicationEnvironment(), 'before {{ failingFunction() }} after', []);
    }

    public function testGivenMissingTemplateWhenIncludingThenLoaderErrorIsThrown(): void
    {
        // Arrange
        $twigSandboxRenderer = $this->createTwigSandboxRenderer();

        // Expect
        $this->expectException(LoaderError::class);

        // Act
        $twigSandboxRenderer->render($this->createApplicationEnvironment(), "before {{ include('missing.twig') }} after", []);
    }

    /**
     * @dataProvider restrictedExpressionDataProvider
     */
    public function testGivenRestrictedExpressionWhenRenderingThenAccessRestrictedIsRenderedInItsPlace(string $expression): void
    {
        // Arrange
        $template = sprintf(static::ACCESS_RESTRICTED_EXPRESSION_TEMPLATE, $expression);

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, $this->createContext());

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function restrictedExpressionDataProvider(): array
    {
        return [
            'restricted application function' => ["getenv('HOME')"],
            'restricted configuration value' => ["configurationValue('feature:tab:group:secret')"],
            'restricted configuration value with a default' => ["configurationValue('feature:tab:group:secret', 'default')"],
            'restricted configuration value with a named key' => ["configurationValue(key: 'feature:tab:group:secret')"],
            'restricted configuration value with a spread key' => ["configurationValue(...{key: 'feature:tab:group:secret'})"],
            'configuration key by position and by name' => ["configurationValue('feature:tab:group:public', key: 'feature:tab:group:secret')"],
            'unknown named argument of a guarded function' => ["configurationValue(name: 'feature:tab:group:secret')"],
            'unknown positional argument of a guarded function' => ["configurationValue('feature:tab:group:public', 'default', 'feature:tab:group:secret')"],
            'configuration key that is not a string' => ["configurationValue(['feature:tab:group:secret'])"],
            'configuration value without a key' => ['configurationValue()'],
            'restricted core function' => ["constant('PHP_VERSION')"],
            'restricted core function with named arguments' => ["constant(constant: 'PHP_VERSION')"],
            'restricted core template function' => ["include_only('block.twig')"],
            'core function restricted by a prefix' => ["enum_cases('Suit')"],
            'application function restricted by a prefix' => ["render_esi('/en/cart')"],
            'function restricted by a prefix with named arguments' => ["render_esi(uri: '/en/cart')"],
            'restricted core test' => ["8 is constant('PHP_INT_SIZE') ? 'yes' : 'no'"],
            'restricted filter' => ["'x'|secret"],
            'filter restricted by a prefix' => ["'x'|hidden_value"],
            'method of an object that is not a transfer' => ['items.count()'],
            'restricted function inside a longer expression' => ["'x' ~ constant('PHP_VERSION') ~ 'y'"],
            'restricted function that is not registered' => ["missingFunction('x')"],
            'function restricted by a prefix that is not registered' => ["chartBar('x')"],
            'restricted filter that is not registered' => ["'x'|missing_filter"],
            'restricted test that is not registered' => ["'x' is missing_test ? 'yes' : 'no'"],
        ];
    }

    /**
     * The sandbox adds a dynamic callable for a restricted name with a `*`, so the policy must restrict the names it
     * matches, including an allowed application filter with such a name.
     */
    public function testGivenRestrictedNameWithWildcardInsideWhenRenderingThenEveryMatchingFilterIsAccessRestricted(): void
    {
        // Arrange
        $applicationEnvironment = $this->createApplicationEnvironment();
        $applicationEnvironment->addFilter(new TwigFilter('axb', fn (string $value): string => strtoupper($value)));
        $twigSandboxRenderer = $this->tester->createTwigSandboxRenderer(
            static::RESTRICTED_TAGS,
            [...static::RESTRICTED_FILTERS, 'a*b'],
            static::RESTRICTED_FUNCTIONS,
            [AbstractTransfer::class],
            static::RESTRICTED_METHOD_PREFIXES,
            static::RESTRICTED_TESTS,
            static::ALLOWED_TEMPLATE_EXTENSIONS,
            static::RESTRICTED_CONFIGURATION_KEYS,
        );

        // Act
        $output = $twigSandboxRenderer->render($applicationEnvironment, "{{ 'x'|axb }}|{{ 'x'|ayb }}", []);

        // Assert
        $this->assertSame(sprintf('%1$s|%1$s', static::ACCESS_RESTRICTED_OUTPUT), $output);
    }

    /**
     * Twig matches the dynamic names in the order they were added, so the restricted names come first.
     */
    public function testGivenAllowedDynamicFunctionMatchingRestrictedPrefixWhenRenderingThenAccessRestrictedIsRendered(): void
    {
        // Arrange
        $applicationEnvironment = $this->createApplicationEnvironment();
        $applicationEnvironment->addFunction(new TwigFunction('c*', fn (string $name): string => sprintf('allowed:%s', $name)));

        // Act
        $output = $this->createTwigSandboxRenderer()->render($applicationEnvironment, "{{ cart() }}|{{ chartBar('x') }}", []);

        // Assert
        $this->assertSame(sprintf('allowed:art|%s', static::ACCESS_RESTRICTED_OUTPUT), $output);
    }

    /**
     * Twig checks tags when it loads the template, and a restricted call outside of an output expression has no
     * expression to replace, so the whole content is replaced.
     *
     * @dataProvider restrictedContentDataProvider
     */
    public function testGivenRestrictedConstructOutsideOfAnOutputExpressionWhenRenderingThenWholeContentIsAccessRestricted(string $template): void
    {
        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, $this->createContext());

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_OUTPUT, $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function restrictedContentDataProvider(): array
    {
        return [
            'restricted tag' => ["before {% include 'block.twig' %} after"],
            'restricted function in a set tag' => ["before {% set version = constant('PHP_VERSION') %}{{ version }} after"],
            'transfer writer in an if tag' => ["before {% if configuration.setYvesThemeName('changed') %}{% endif %} after"],
            'function name as an arrow in a set tag' => ["before {% set names = ['a']|map('strtoupper') %}{{ names|join }} after"],
            'restricted function in a set tag of a block rendered by the block function' => [
                "{% if false %}{% block greeting %}partial {% set version = constant('PHP_VERSION') %}{% endblock %}{% endif %}before {{ block('greeting') }} after",
            ],
        ];
    }

    /**
     * @dataProvider restrictedContentInDebugModeDataProvider
     */
    public function testGivenDebugModeWhenRenderingRestrictedContentThenSecurityErrorIsThrown(string $template): void
    {
        // Arrange
        $applicationEnvironment = $this->createApplicationEnvironment(true);

        // Expect
        $this->expectException(SecurityError::class);

        // Act
        $this->createTwigSandboxRenderer()->render($applicationEnvironment, $template, $this->createContext());
    }

    /**
     * @return array<string, array<string>>
     */
    public static function restrictedContentInDebugModeDataProvider(): array
    {
        return [
            'restricted function in an output expression' => ["before {{ constant('PHP_VERSION') }} after"],
            'transfer writer in an output expression' => ["before {{ configuration.setYvesThemeName('changed') }} after"],
            'fragment that is not internal' => ["before {{ render('https://example.com/en/cart') }} after"],
            'restricted configuration value' => ["before {{ configurationValue('feature:tab:group:secret') }} after"],
            'template name that is not allowed' => ["before {{ include('block.php') }} after"],
            'restricted tag' => ["before {% include 'block.twig' %} after"],
            'function name as an arrow' => ["before {{ ['a']|map('strtoupper')|join }} after"],
        ];
    }

    public function testGivenTransferReaderMethodsWhenRenderingThenTheyAreExecuted(): void
    {
        // Arrange
        $template = '{{ configuration.toArray().yves_theme_name }} {{ configuration.getYvesThemeName() }} {{ configuration.yvesThemeName }}';
        $context = ['configuration' => (new TwigConfigurationResponseTransfer())->setYvesThemeName(static::THEME_NAME)];

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, $context);

        // Assert
        $this->assertSame(sprintf('%1$s %1$s %1$s', static::THEME_NAME), $output);
    }

    /**
     * @dataProvider transferWriterTemplateDataProvider
     */
    public function testGivenTransferWriterMethodWhenRenderingThenAccessRestrictedIsRenderedAndTransferIsNotChanged(string $expression): void
    {
        // Arrange
        $context = $this->createContext();

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), sprintf(static::ACCESS_RESTRICTED_EXPRESSION_TEMPLATE, $expression), $context);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
        $this->assertSame(static::THEME_NAME, $context['configuration']->getYvesThemeName());
    }

    /**
     * @return array<string, array<string>>
     */
    public static function transferWriterTemplateDataProvider(): array
    {
        return [
            'setter' => ["configuration.setYvesThemeName('changed')"],
            'setter with OrFail suffix' => ["configuration.setYvesThemeNameOrFail('changed')"],
            'fromArray' => ["configuration.fromArray({'yves_theme_name': 'changed'})"],
            'offsetSet' => ["configuration.offsetSet('yvesThemeName', 'changed')"],
            'offsetUnset' => ["configuration.offsetUnset('yvesThemeName')"],
            'unserialize' => ["configuration.unserialize('a:0:{}')"],
            'magic method' => ['configuration.__unserialize({})'],
            'setter in upper case' => ["configuration.SETYvesThemeName('changed')"],
            'fromArray in upper case' => ["configuration.FROMARRAY({'yves_theme_name': 'changed'})"],
            'magic method in upper case' => ['configuration.__UNSERIALIZE({})'],
        ];
    }

    /**
     * @dataProvider internalFragmentTemplateDataProvider
     */
    public function testGivenInternalFragmentWhenRenderingThenFragmentIsRendered(string $template, string $expectedOutput): void
    {
        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame($expectedOutput, $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function internalFragmentTemplateDataProvider(): array
    {
        return [
            'relative path' => ["{{ render('/en/cart') }}", 'path:/en/cart'],
            'relative path with a query' => ["{{ render('/en/cart?page=2') }}", 'path:/en/cart?page=2'],
            'underscore in a path' => ["{{ render('/en/my_page') }}", 'path:/en/my_page'],
            'dot in a path' => ["{{ render('/en/page.html') }}", 'path:/en/page.html'],
            'root path' => ["{{ render('/') }}", 'path:/'],
            'path without a leading slash' => ["{{ render('en/cart') }}", 'path:en/cart'],
            'parent directory segment' => ["{{ render('/en/../cart') }}", 'path:/en/../cart'],
            'encoded characters in a path' => ["{{ render('/en/my%20page') }}", 'path:/en/my%20page'],
            'URL fragment' => ["{{ render('/en/cart#top') }}", 'path:/en/cart#top'],
            'underscore inside a path segment' => ["{{ render('/en/page_1/my_page') }}", 'path:/en/page_1/my_page'],
            'script extension followed by a hyphen' => ["{{ render('/en/foo.php-tips') }}", 'path:/en/foo.php-tips'],
            'script extension followed by another extension' => ["{{ render('/en/a.php.html') }}", 'path:/en/a.php.html'],
            'script extension in a query value' => ["{{ render('/en/cart?file=a.php') }}", 'path:/en/cart?file=a.php'],
            'named URI' => ["{{ render(uri: '/en/cart') }}", 'path:/en/cart'],
            'named inline options' => ["{{ render('/en/cart', options: {strategy: 'inline'}) }}", 'path:/en/cart'],
            'spread URI' => ["{{ render(...{uri: '/en/cart'}) }}", 'path:/en/cart'],
            'URI captured by a set tag' => ['{% set uri %}/en/cart{% endset %}{{ render(uri) }}', 'path:/en/cart'],
            'inline strategy and ignored errors' => ["{{ render('/en/cart', {strategy: 'inline', ignore_errors: true}) }}", 'path:/en/cart'],
            'controller action' => ["{{ render(controller('/cart/cart/index')) }}", 'controller:/cart/cart/index'],
            'controller reference with a module only' => ["{{ render(controller('/cart')) }}", 'controller:/cart'],
            'controller reference with a module and a controller' => ["{{ render(controller('/cart/cart')) }}", 'controller:/cart/cart'],
            'controller action with attributes and a query' => [
                "{{ render(controller('/self-service-portal/list-asset-service/index', {reference: 'x'}, {page: 2})) }}",
                'controller:/self-service-portal/list-asset-service/index',
            ],
        ];
    }

    /**
     * PHP warns when `parse_str()` gets more query parameters than `max_input_vars`.
     */
    public function testGivenRelativeUrlWithMoreQueryParametersThanMaxInputVarsWhenRenderingThenFragmentIsRendered(): void
    {
        // Arrange
        $queryParameterNames = array_map(fn (int $i): string => sprintf('parameter%d', $i), range(0, (int)ini_get('max_input_vars')));
        $uri = sprintf('/en/cart?%s', http_build_query(array_fill_keys($queryParameterNames, 'value')));

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), '{{ render(uri)|raw }}', ['uri' => $uri]);

        // Assert
        $this->assertSame(sprintf('path:%s', $uri), $output);
    }

    /**
     * @dataProvider unsafeFragmentTemplateDataProvider
     */
    public function testGivenFragmentThatIsNotInternalWhenRenderingThenAccessRestrictedIsRendered(string $template): void
    {
        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_OUTPUT, $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function unsafeFragmentTemplateDataProvider(): array
    {
        return [
            'absolute URL' => ["{{ render('https://example.com/en/cart') }}"],
            'protocol-relative URL' => ["{{ render('//example.com/en/cart') }}"],
            'URL with a scheme only' => ["{{ render('javascript:alert(1)') }}"],
            'host and port without a scheme' => ["{{ render('example.com:80/en/cart') }}"],
            'user info' => ["{{ render('https://user@example.com/en/cart') }}"],
            'fragment path' => ["{{ render('/_fragment?_path=_controller%3Dtwig') }}"],
            'fragment path without a reserved query parameter' => ["{{ render('/_fragment') }}"],
            'reserved query parameter after an HTML entity' => ["{{ render('/en/cart?x=1&amp;_path=_controller%3Dtwig') }}"],
            'reserved controller query parameter after an HTML entity' => ["{{ render('/en/cart?x=1&amp;_controller=twig') }}"],
            'encoded slash before the fragment path' => ["{{ render('/en%2F_fragment') }}"],
            'path segment starting with an underscore' => ["{{ render('/en/_profiler') }}"],
            'script name before a path' => ["{{ render('/index.php/en/cart') }}"],
            'script extension in upper case at the end of a path' => ["{{ render('/en/cart.PHP') }}"],
            'URI given by position and by name' => ["{{ render('/en/cart', uri: '/en/my_page') }}"],
            'backslash in a path' => ["{{ render('/en\\\\cart') }}"],
            'tab in a path' => ["{{ render('/en/\tcart') }}"],
            'encoded fragment path' => ["{{ render('/%5Ffragment?_path=_controller%3Dtwig') }}"],
            'script name before the fragment path' => ["{{ render('/index.php/_fragment?_path=_controller%3Dtwig') }}"],
            'script name joined to the fragment path' => ["{{ render('/index.php_fragment?_path=_controller%3Dtwig') }}"],
            'reserved query parameter of a path' => ["{{ render('/en/cart?_path=_controller%3Dtwig') }}"],
            'encoded reserved query parameter of a path' => ["{{ render('/en/cart?%5Fpath=_controller%3Dtwig') }}"],
            'reserved query parameter of a path with an underscore' => ["{{ render('/en/my_page?_controller=twig') }}"],
            'hinclude strategy' => ["{{ render('/en/cart', {strategy: 'hinclude'}) }}"],
            'alternative fragment' => ["{{ render('/en/cart', {alt: 'https://example.com'}) }}"],
            'alternative fragment in spread options' => ["{{ render('/en/cart', ...{options: {alt: '/_fragment?_path=_controller%3Dtwig', strategy: 'esi'}}) }}"],
            'strategy in named options' => ["{{ render('/en/cart', options: {strategy: 'hinclude'}) }}"],
            'absolute URL as a spread URI' => ["{{ render(...{uri: 'https://example.com/en/cart'}) }}"],
            'URI that is not a string' => ["{{ render(['/en/cart']) }}"],
            'service method reference' => ["{{ render(controller('twig::render')) }}"],
            'class method reference' => ["{{ render(controller('Spryker\\\\Yves\\\\Kernel\\\\Controller\\\\AbstractController::indexAction')) }}"],
            'reserved controller attribute' => ["{{ render(controller('/cart/cart/index', {_controller: 'twig::render'})) }}"],
            'reserved query parameter' => ["{{ render(controller('/cart/cart/index', {}, {_path: '_controller=twig::render'})) }}"],
            'line feed after a controller reference' => ["{{ render(controller('/cart/cart/index\n')) }}"],
        ];
    }

    /**
     * Every nested fragment is rendered by a new renderer, as a sub-request may create a new factory. The `render()`
     * function stops itself after ten calls, so the test fails instead of running out of memory without the limit.
     */
    public function testGivenFragmentRenderingItselfWhenRenderingThenNestedFragmentBeyondTheLimitIsAccessRestricted(): void
    {
        // Arrange
        $applicationEnvironment = $this->createRecursiveRenderApplicationEnvironment(false);

        // Act
        $output = $this->createTwigSandboxRenderer()->render($applicationEnvironment, "{{ render('/') }}", []);
        $nextOutput = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), "{{ render('/') }}", []);

        // Assert
        $this->assertSame(sprintf('[[[%s]]]', static::ACCESS_RESTRICTED_OUTPUT), $output);
        $this->assertSame('path:/', $nextOutput);
    }

    public function testGivenFragmentRenderingItselfInDebugModeWhenRenderingThenSecurityErrorIsThrownAndNextFragmentIsRendered(): void
    {
        // Arrange
        $applicationEnvironment = $this->createRecursiveRenderApplicationEnvironment(true);

        // Act
        $renderError = $this->tester->findRenderError($this->createTwigSandboxRenderer(), $applicationEnvironment, "{{ render('/') }}");
        $nextOutput = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), "{{ render('/') }}", []);

        // Assert
        $this->assertInstanceOf(SecurityError::class, $renderError);
        $this->assertSame('path:/', $nextOutput);
    }

    /**
     * The third nested fragment fails, so three `render()` calls are in progress when the error is thrown. They must
     * not stay counted, or the next fragment would be restricted.
     */
    public function testGivenNestedFragmentThatFailsWhenRenderingThenRuntimeErrorIsThrownAndNextFragmentIsRendered(): void
    {
        // Arrange
        $applicationEnvironment = $this->createRecursiveRenderApplicationEnvironment(false, 3);

        // Act
        $renderError = $this->tester->findRenderError($this->createTwigSandboxRenderer(), $applicationEnvironment, "{{ render('/') }}");
        $nextOutput = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), "{{ render('/') }}", []);

        // Assert
        $this->assertInstanceOf(RuntimeError::class, $renderError);
        $this->assertSame('path:/', $nextOutput);
    }

    /**
     * The application registers `render()` as a method of the Symfony runtime, which only the application environment
     * can load, so the call is bound to the application runtime before the guard checks it.
     */
    public function testGivenRenderFunctionOfHttpKernelExtensionWhenRenderingThenOnlyInternalFragmentsAreRenderedByTheApplicationRuntime(): void
    {
        // Arrange
        $applicationEnvironment = new Environment(new ArrayLoader());
        $applicationEnvironment->addExtension(new HttpKernelExtension());
        $applicationEnvironment->addRuntimeLoader(new FactoryRuntimeLoader([
            HttpKernelRuntime::class => fn (): HttpKernelRuntime => new HttpKernelRuntime($this->createFragmentHandler()),
        ]));
        $template = "{{ render('/en/cart') }}|{{ render(uri: '/en/my_page') }}|{{ render(controller('/cart/cart/index')) }}|{{ render('/en/cart?x=1&amp;_path=_controller%3Dtwig') }}";

        // Act
        $output = $this->createTwigSandboxRenderer()->render($applicationEnvironment, $template, []);

        // Assert
        $this->assertSame(sprintf('fragment:/en/cart|fragment:/en/my_page|fragment:/cart/cart/index|%s', static::ACCESS_RESTRICTED_OUTPUT), $output);
    }

    public function testGivenTemplateNameWithAllowedExtensionWhenIncludingThenTemplateIsRenderedInTheSandbox(): void
    {
        // Arrange
        $template = "{{ include('block.twig') }}|{{ include('block.html') }}|{{ include(['missing.twig', 'block.twig']) }}|{{ source('block.twig') }}|{{ include('restricted.twig') }}";

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, ['name' => static::THEME_NAME]);

        // Assert
        $this->assertSame(sprintf('Hello %1$s|<b>%1$s</b>|Hello %1$s|Hello {{ name }}|ACCESS RESTRICTED', static::THEME_NAME), $output);
    }

    /**
     * The application loader has a template of every name, so the name rule rejects them, not a missing template.
     *
     * @dataProvider templateNameThatIsNotAllowedDataProvider
     */
    public function testGivenTemplateNameThatIsNotAllowedWhenIncludingThenAccessRestrictedIsRendered(string $expression): void
    {
        // Arrange
        $template = sprintf(static::ACCESS_RESTRICTED_EXPRESSION_TEMPLATE, $expression);

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, ['name' => static::THEME_NAME]);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function templateNameThatIsNotAllowedDataProvider(): array
    {
        return [
            'include with an extension that is not allowed' => ["include('block.php')"],
            'include with a parent directory segment' => ["include('../block.twig')"],
            'include with an absolute path' => ["include('/block.twig')"],
            'include with a name that is not allowed among names' => ["include(['block.php', 'block.twig'])"],
            'source with an extension that is not allowed' => ["source('block.php')"],
            'source with a parent directory segment' => ["source('../block.twig')"],
            'source with an absolute path' => ["source('/block.twig')"],
        ];
    }

    /**
     * `include()` renders the whole template before it returns, so no partial output of the template is rendered.
     */
    public function testGivenIncludedTemplateWithRestrictedCallOutsideOfAnOutputExpressionWhenIncludingThenAccessRestrictedIsRenderedInItsPlace(): void
    {
        // Arrange
        $template = sprintf(static::ACCESS_RESTRICTED_EXPRESSION_TEMPLATE, "include('restricted-set.twig')");

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    public function testGivenTemplateNameWithControlCharacterWhenIncludingThenAccessRestrictedIsRendered(): void
    {
        // Arrange
        $template = sprintf(static::ACCESS_RESTRICTED_EXPRESSION_TEMPLATE, 'include(templateName)');

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, ['templateName' => "block\0.twig"]);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    public function testGivenApplicationGlobalInContextWhenRenderingThenGlobalIsNotPassedToTemplate(): void
    {
        // Arrange
        $context = [TwigConfig::GLOBAL_VARIABLE_NAME_APPLICATION => new ArrayObject(['secret' => 'application-secret'])];

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), "{{ app.secret|default('none') }}", $context);

        // Assert
        $this->assertSame('none', $output);
    }

    public function testGivenFunctionNeedingEnvironmentWhenRenderingThenApplicationEnvironmentAndGlobalsArePassed(): void
    {
        // Arrange
        $applicationEnvironment = $this->createApplicationEnvironment();

        // Act
        $output = $this->createTwigSandboxRenderer()->render($applicationEnvironment, '{{ widget() }}', [TwigConfig::GLOBAL_VARIABLE_NAME_APPLICATION => new ArrayObject()]);

        // Assert
        $this->assertSame('application environment with application global', $output);
    }

    public function testGivenExecuteFilterIfExistsWhenRenderingThenRestrictedFiltersAreNotExecuted(): void
    {
        // Arrange
        $template = "{{ 5|executeFilterIfExists('formatPrice') }}|{{ 5|executeFilterIfExists('secret') }}|{{ 5|executeFilterIfExists('hidden_value') }}";

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame('5.00|5|5', $output);
    }

    public function testGivenCallablesOfApplicationExtensionAndRuntimeWhenRenderingThenTheyAreExecuted(): void
    {
        // Arrange
        $applicationEnvironment = $this->createApplicationEnvironment();
        $applicationEnvironment->addExtension(new TwigExtensionStub());
        $applicationEnvironment->addRuntimeLoader(new FactoryRuntimeLoader([TwigRuntimeStub::class => fn (): TwigRuntimeStub => new TwigRuntimeStub()]));

        // Act
        $template = "{{ 'a'|extensionFilter }} {{ 'b'|firstClassCallableFilter }} {{ 'c'|runtimeFilter }} {{ extensionFunction('d') }}";
        $output = $this->createTwigSandboxRenderer()->render($applicationEnvironment, $template, []);

        // Assert
        $this->assertSame('extension:a extension:b runtime:c extension:d', $output);
    }

    /**
     * @dataProvider namedAndVariadicArgumentTemplateDataProvider
     */
    public function testGivenNamedAndVariadicArgumentsOfApplicationCallablesWhenRenderingThenTheyArePassedAsOutsideOfTheSandbox(
        string $template,
        string $expectedOutput
    ): void {
        // Arrange
        $applicationEnvironment = $this->createApplicationEnvironment();
        $applicationEnvironment->addExtension(new TwigExtensionStub());
        $applicationEnvironment->addRuntimeLoader(new FactoryRuntimeLoader([TwigRuntimeStub::class => fn (): TwigRuntimeStub => new TwigRuntimeStub()]));

        // Act
        $output = $this->createTwigSandboxRenderer()->render($applicationEnvironment, $template, []);

        // Assert
        $this->assertSame($expectedOutput, $output);
        $this->assertSame($applicationEnvironment->createTemplate($template)->render(), $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function namedAndVariadicArgumentTemplateDataProvider(): array
    {
        return [
            'extension filter with a named argument' => ["{{ 'a'|extensionFormat(timeZone: 'Asia/Tokyo') }}", 'default:a:Asia/Tokyo'],
            'extension filter with a positional and a snake case named argument' => ["{{ 'a'|extensionFormat('p', time_zone='Asia/Tokyo') }}", 'p:a:Asia/Tokyo'],
            'first-class callable filter with a named argument' => ["{{ 'a'|firstClassCallableFormat(prefix: 'p') }}", 'p:a:UTC'],
            'runtime filter with a named argument' => ["{{ 'a'|runtimeFormat(time_zone: 'Asia/Tokyo') }}", 'runtime:default:a:Asia/Tokyo'],
            'extension function with a named argument' => ["{{ extensionFormatFunction('a', time_zone: 'Asia/Tokyo') }}", 'default:a:Asia/Tokyo'],
            'core filter with a named argument' => ["{{ '2026-01-02 03:04 UTC'|date('H:i', timezone='Asia/Tokyo') }}", '12:04'],
            'core function with a named argument' => ["{{ date('2026-01-02', timezone='UTC')|date('Y') }}", '2026'],
            'variadic function with an array parameter and positional arguments' => ["{{ variadicArrayFunction('n', 'a', 'b') }}", 'n:a,b'],
            'variadic function with an array parameter and named arguments' => ["{{ variadicArrayFunction(name: 'n', key: 'v') }}", 'n:v'],
            'variadic function with a variadic parameter' => ["{{ variadicFunction('a', 'b') }}", 'a,b'],
        ];
    }

    /**
     * @dataProvider configurationValueTemplateDataProvider
     */
    public function testGivenConfigurationKeyThatIsNotRestrictedWhenRenderingThenConfigurationValueIsRendered(string $template): void
    {
        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame(sprintf('value:%s', static::CONFIGURATION_KEY_PUBLIC), $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function configurationValueTemplateDataProvider(): array
    {
        return [
            'key as an argument' => ["{{ configurationValue('feature:tab:group:public') }}"],
            'key and default as named arguments' => ["{{ configurationValue(key: 'feature:tab:group:public', default: 'default') }}"],
            'key as a spread argument' => ["{{ configurationValue(...{key: 'feature:tab:group:public'}) }}"],
            'key captured by a set tag' => ['{% set key %}feature:tab:group:public{% endset %}{{ configurationValue(key) }}'],
        ];
    }

    /**
     * A key captured by a `set` tag is a `\Twig\Markup` object, not a string.
     */
    public function testGivenRestrictedConfigurationKeyCapturedBySetTagWhenRenderingThenAccessRestrictedIsRenderedInItsPlace(): void
    {
        // Arrange
        $template = sprintf('{%% set key %%}%s{%% endset %%}before {{ configurationValue(key) }} after', static::CONFIGURATION_KEY_SECRET);

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    /**
     * @dataProvider configurationValuesTemplateDataProvider
     */
    public function testGivenConfigurationKeyPrefixWhenRenderingConfigurationValuesThenRestrictedKeysAreLeftOut(string $prefixArgument): void
    {
        // Arrange
        $template = sprintf('{%% set prefix %%}%s{%% endset %%}{%% for key, value in configurationValues(%s) %%}{{ key }}={{ value }};{%% endfor %%}', static::CONFIGURATION_KEY_PREFIX, $prefixArgument);

        // Act
        $output = $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(), $template, []);

        // Assert
        $this->assertSame('public=public-value;', $output);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function configurationValuesTemplateDataProvider(): array
    {
        return [
            'prefix as an argument' => ["'feature:tab:group'"],
            'prefix as a named argument' => ["prefix: 'feature:tab:group'"],
            'prefix as a spread argument' => ["...{prefix: 'feature:tab:group'}"],
            'prefix captured by a set tag' => ['prefix'],
        ];
    }

    /**
     * @dataProvider restrictedTemplateDataProvider
     */
    public function testGivenRestrictedContentWhenRenderingThenRestrictionIsLoggedAsWarning(string $template): void
    {
        // Arrange
        $loggerStub = new LoggerStub();

        // Act
        $this->createTwigSandboxRenderer($loggerStub)->render($this->createApplicationEnvironment(), $template, $this->createContext());

        // Assert
        $this->assertCount(1, $loggerStub->getRecords());
        $this->assertSame(LogLevel::WARNING, $loggerStub->getRecords()[0]['level']);
        $this->assertStringContainsString(static::ACCESS_RESTRICTED_OUTPUT, $loggerStub->getRecords()[0]['message']);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function restrictedTemplateDataProvider(): array
    {
        return [
            'restricted output expression' => ["before {{ constant('PHP_VERSION') }} after"],
            'restricted tag' => ["before {% include 'block.twig' %} after"],
            'function name as an arrow' => ["before {{ ['a']|map('strtoupper')|join }} after"],
        ];
    }

    /**
     * Twig compiles a filter of Twig core into a static call, so a restriction added later must not reuse the
     * compiled template.
     */
    public function testGivenTemplateCompiledBeforeFilterWasRestrictedWhenRenderingThenAccessRestrictedIsRendered(): void
    {
        // Arrange
        $template = "before {{ 'x'|upper }} after";
        $this->cacheDirectory = sprintf('%s/twig-sandbox-%s', sys_get_temp_dir(), uniqid());
        $this->createTwigSandboxRenderer()->render($this->createApplicationEnvironment(false, $this->cacheDirectory), $template, []);
        $twigSandboxRenderer = $this->tester->createTwigSandboxRenderer(
            static::RESTRICTED_TAGS,
            [...static::RESTRICTED_FILTERS, 'upper'],
            static::RESTRICTED_FUNCTIONS,
            [AbstractTransfer::class],
            static::RESTRICTED_METHOD_PREFIXES,
            static::RESTRICTED_TESTS,
            static::ALLOWED_TEMPLATE_EXTENSIONS,
            static::RESTRICTED_CONFIGURATION_KEYS,
        );

        // Act
        $output = $twigSandboxRenderer->render($this->createApplicationEnvironment(false, $this->cacheDirectory), $template, []);

        // Assert
        $this->assertSame(static::ACCESS_RESTRICTED_EXPRESSION_OUTPUT, $output);
    }

    public function testGivenTwoRestrictedExpressionsWhenRenderingThenEachRestrictionIsLogged(): void
    {
        // Arrange
        $loggerStub = new LoggerStub();

        // Act
        $output = $this->createTwigSandboxRenderer($loggerStub)->render(
            $this->createApplicationEnvironment(),
            "{{ constant('PHP_VERSION') }}|{{ getenv('HOME') }}",
            [],
        );

        // Assert
        $this->assertSame(sprintf('%1$s|%1$s', static::ACCESS_RESTRICTED_OUTPUT), $output);
        $this->assertCount(2, $loggerStub->getRecords());
        $this->assertStringContainsString('constant', $loggerStub->getRecords()[0]['message']);
        $this->assertStringContainsString('getenv', $loggerStub->getRecords()[1]['message']);
    }

    public function testGivenDebugModeWhenRenderingRestrictedContentThenRestrictionIsNotLogged(): void
    {
        // Arrange
        $loggerStub = new LoggerStub();

        try {
            // Act
            $this->createTwigSandboxRenderer($loggerStub)->render($this->createApplicationEnvironment(true), "{{ constant('PHP_VERSION') }}", []);
        } catch (SecurityError) {
            // Assert
            $this->assertSame([], $loggerStub->getRecords());

            return;
        }

        $this->fail('The security error was not thrown in debug mode.');
    }

    protected function createTwigSandboxRenderer(?LoggerStub $loggerStub = null): TwigSandboxRendererInterface
    {
        return $this->tester->createTwigSandboxRenderer(
            static::RESTRICTED_TAGS,
            static::RESTRICTED_FILTERS,
            static::RESTRICTED_FUNCTIONS,
            [AbstractTransfer::class],
            static::RESTRICTED_METHOD_PREFIXES,
            static::RESTRICTED_TESTS,
            static::ALLOWED_TEMPLATE_EXTENSIONS,
            static::RESTRICTED_CONFIGURATION_KEYS,
            $loggerStub,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function createContext(): array
    {
        return [
            'configuration' => (new TwigConfigurationResponseTransfer())->setYvesThemeName(static::THEME_NAME),
            'items' => new ArrayObject(['a']),
        ];
    }

    protected function createApplicationEnvironment(bool $isDebug = false, string|false $cacheDirectory = false): Environment
    {
        $applicationEnvironment = (new EnvironmentCoreExtension())->extend(
            new Environment(new ArrayLoader(static::APPLICATION_TEMPLATES), ['debug' => $isDebug, 'cache' => $cacheDirectory]),
        );
        $applicationEnvironment->addGlobal(TwigConfig::GLOBAL_VARIABLE_NAME_APPLICATION, new ArrayObject(['secret' => 'application-secret']));
        $applicationEnvironment->addFilter(new TwigFilter('price', fn ($value): string => sprintf('EUR %s', $value)));
        $applicationEnvironment->addFilter(new TwigFilter('formatPrice', fn ($value): string => number_format($value, 2)));
        $applicationEnvironment->addFilter(new TwigFilter('secret', fn (): string => 'application-secret'));
        $applicationEnvironment->addFilter(new TwigFilter('hidden_value', fn (): string => 'application-secret'));
        $applicationEnvironment->addFilter((new FilterFactory())->createExecuteFilterIfExistsFilter($applicationEnvironment));
        $applicationEnvironment->addFunction(new TwigFunction('getenv', fn (): string => 'application-secret'));
        $applicationEnvironment->addFunction(new TwigFunction('failingFunction', fn (): string => throw new RuntimeError('The function failed.')));
        $applicationEnvironment->addFunction(new TwigFunction('configurationValue', fn (string $key, mixed $default = null): string => sprintf('value:%s', $key)));
        $applicationEnvironment->addFunction(new TwigFunction('configurationValues', fn (string $prefix): array => ['public' => 'public-value', 'secret' => 'secret-value']));
        $applicationEnvironment->addFunction($this->createWidgetFunction($applicationEnvironment));
        $applicationEnvironment->addFunction(new TwigFunction('render', fn (string|ControllerReference $uri, array $options = []): string => is_string($uri) ? sprintf('path:%s', $uri) : sprintf('controller:%s', $uri->controller)));
        $applicationEnvironment->addFunction(new TwigFunction('controller', [HttpKernelExtension::class, 'controller']));
        $applicationEnvironment->addFunction(new TwigFunction('render_*', fn (string $strategy, string $uri): string => sprintf('%s:%s', $strategy, $uri)));

        return $applicationEnvironment;
    }

    protected function createFragmentHandler(): FragmentHandler
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/'));

        return new FragmentHandler($requestStack, [new FragmentRendererStub()]);
    }

    protected function createRecursiveRenderApplicationEnvironment(bool $isDebug, ?int $failingRenderCallNumber = null): Environment
    {
        $applicationEnvironment = new Environment(new ArrayLoader(), ['debug' => $isDebug]);
        $renderCallCount = 0;
        $applicationEnvironment->addFunction(new TwigFunction(
            'render',
            function (string $uri) use ($applicationEnvironment, $failingRenderCallNumber, &$renderCallCount): string {
                $renderCallCount++;

                if ($renderCallCount === $failingRenderCallNumber) {
                    throw new RuntimeException('The fragment failed.');
                }

                if ($renderCallCount > 10) {
                    return 'unlimited';
                }

                return $this->createTwigSandboxRenderer()->render($applicationEnvironment, sprintf("[{{ render('%s') }}]", $uri), []);
            },
        ));

        return $applicationEnvironment;
    }

    protected function createWidgetFunction(Environment $applicationEnvironment): TwigFunction
    {
        return new TwigFunction(
            'widget',
            fn (Environment $environment, array $context): string => sprintf(
                '%s environment with %s global',
                $environment === $applicationEnvironment ? 'application' : 'sandbox',
                isset($context[TwigConfig::GLOBAL_VARIABLE_NAME_APPLICATION]) ? 'application' : 'no application',
            ),
            ['needs_environment' => true, 'needs_context' => true],
        );
    }
}
