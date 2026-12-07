<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Source;
use Twig\TwigFunction;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class FoundationThemeTest extends TestCase
{
    private Environment $twig;

    protected function setUp(): void
    {
        parent::setUp();

        // Use an uninstalled application and fixture content, without a live database.
        foreach ([
            'APP_ENV' => 'local',
            'APP_NAME' => 'Example Site',
            'APP_URL' => 'https://example.test',
            'INSTALLED' => 'false',
            'STANDARD_THEME' => 'threetwentynine.theme.foundation',
            'CACHE_DRIVER' => 'array',
            'SESSION_DRIVER' => 'array',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
        ] as $name => $value) {
            putenv($name.'='.$value);
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
        $_SERVER['HTTP_HOST'] = 'example.test';
        $_SERVER['REQUEST_URI'] = '/';

        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $app['view']->addNamespace('foundation_tests', __DIR__.'/fixtures/foundation');
        $this->twig = $app->make('twig');
    }

    public function test_default_theme_registers_and_renders_layouts_with_assets(): void
    {
        $theme = app('theme.collection')->current();
        $this->assertSame('threetwentynine.theme.foundation', $theme->getNamespace());
        $this->assertSame('pyrocms.theme.accelerant', app('theme.collection')->active('admin')->getNamespace());
        $this->addContentFixtures();

        foreach (['default', 'home'] as $layout) {
            $html = view('foundation_tests::page', ['theme_layout' => 'theme::layouts/'.$layout])->render();

            $this->assertStringContainsString('Example content', $html);
            $this->assertStringContainsString('<title>Example Site</title>', $html);
            $this->assertStringNotContainsString('href=""', $html);
            $this->assertStringContainsString('aria-label="Toggle navigation"', $html);
            $this->assertPublishedAssets($html);
            $this->assertCdnAssets($html);
        }
    }

    public function test_nested_navigation_uses_each_links_active_state_and_valid_list_items(): void
    {
        $this->addContentFixtures();
        $html = view('theme::partials/nav')->render();
        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);

        $this->assertSame(0, $xpath->query('//ul/a')->length);
        $this->assertSame(0, $xpath->query('//a[@href="/parent"][@class="active"]')->length);
        $this->assertSame(1, $xpath->query('//a[@href="/child"][@class="active"]')->length);
        $this->assertSame(0, $xpath->query('//a[@href="/grandchild"][@class="active"]')->length);
        $this->assertSame(1, $xpath->query('//a[@href="/leaf"][@class="active"]')->length);
    }

    public function test_error_pages_render_without_content_modules_or_database(): void
    {
        foreach ([404, 500, 503] as $status) {
            $this->assertSame('theme::errors.'.$status, app(\Anomaly\Streams\Platform\View\ViewOverrides::class)->get('streams::errors.'.$status));
            $html = view('threetwentynine.theme.foundation::errors/'.$status)->render();
            $this->assertStringContainsString((string) $status, $html);
            $this->assertStringContainsString('Example Site', $html);
            $this->assertStringNotContainsString('nav-menu', $html);
        }
    }

    public function test_profile_renders_without_the_optional_forum_module(): void
    {
        $this->addContentFixtures();
        $html = view('threetwentynine.theme.foundation::addons/anomaly/users-module/users/view')->render();

        $this->assertStringContainsString('A Members Only Page', $html);
        $this->assertStringNotContainsString('Forum Discussions', $html);
    }

    public function test_all_copied_templates_compile_on_twig3(): void
    {
        $this->addContentFixtures();
        view('theme::partials/messages')->render();
        $directory = base_path('addons/shared/threetwentynine/foundation-theme/resources/views');
        $count = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory)) as $file) {
            if ($file->getExtension() !== 'twig') {
                continue;
            }
            $this->twig->compileSource(new Source(file_get_contents($file->getPathname()), $file->getPathname()));
            $count++;
        }

        $this->assertGreaterThan(40, $count);
    }

    private function addContentFixtures(): void
    {
        $this->twig->addExtension(new \Anomaly\UsersModule\UsersModulePlugin());
        $this->twig->addFunction(new TwigFunction('user', fn () => null));
        $this->twig->addFunction(new TwigFunction('variable', fn () => null));
        $this->twig->addFunction(new TwigFunction('links', fn () => new class {
            public function get()
            {
                $link = fn ($slug, $current, $children = []) => [
                    'parent_id' => null, 'title' => ucfirst($slug), 'url' => '/'.$slug,
                    'target' => '_self', 'current' => $current, 'children' => $children,
                ];

                return collect([$link('parent', false, [
                    $link('child', true, [$link('grandchild', false, [$link('leaf', true)])]),
                ])]);
            }
        }));
    }

    private function assertPublishedAssets(string $html): void
    {
        preg_match_all('/(?:href|src)="(\/app\/[^\"]+)"/', $html, $matches);
        $this->assertCount(2, $matches[1]);
        foreach ($matches[1] as $url) {
            $path = public_path(ltrim(parse_url(html_entity_decode($url), PHP_URL_PATH), '/'));
            $this->assertFileExists($path);
            $contents = file_get_contents($path);
            $this->assertNotEmpty($contents);
            $this->assertStringNotContainsString('{{ asset_path', $contents);
            if (str_ends_with($path, '.js')) {
                $this->assertStringContainsString('$(document).foundation()', $contents);
                $this->assertStringNotContainsString('webpack', $contents);
            }
        }
    }

    private function assertCdnAssets(string $html): void
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $scripts = $xpath->query('//script[@src]');
        $expected = [
            'https://cdnjs.cloudflare.com/ajax/libs/jquery/4.1.0/jquery.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/what-input/6.0.2/what-input.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/foundation/6.9.0/js/foundation.min.js',
        ];

        $this->assertSame(4, $scripts->length);
        foreach ($expected as $index => $url) {
            $this->assertSame($url, $scripts->item($index)->getAttribute('src'));
        }
        $this->assertStringContainsString('foundation-theme.js', $scripts->item(3)->getAttribute('src'));

        $assets = $xpath->query('//script[starts-with(@src,"https://cdnjs.cloudflare.com/")] | //link[@rel="stylesheet"][starts-with(@href,"https://cdnjs.cloudflare.com/")]');
        $this->assertSame(6, $assets->length);
        foreach ($assets as $asset) {
            $this->assertMatchesRegularExpression('/^sha384-[A-Za-z0-9+\/]{64}$/', $asset->getAttribute('integrity'));
            $this->assertSame('anonymous', $asset->getAttribute('crossorigin'));
        }
        $this->assertStringContainsString('/foundation/6.9.0/css/foundation.min.css', $html);
        $this->assertStringContainsString('/font-awesome/7.3.1/css/v4-shims.min.css', $html);
        $this->assertStringNotContainsString('apis.google.com', $html);
    }
}
