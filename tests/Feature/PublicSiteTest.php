<?php

declare(strict_types=1);

namespace Tests\Feature;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;
use Inertia\Ssr\SsrRenderFailed;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_public_pages_use_canonical_urls_from_the_configured_origin(): void
    {
        $this->withoutVite();
        config(['app.url' => 'https://game.example/', 'inertia.ssr.enabled' => false]);

        $this->get('http://internal.example/?utm_source=forum')
            ->assertOk()
            ->assertSee('lang="ru"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('auth.user', null)
                ->where('canonicalUrl', 'https://game.example/'));

        $this->get('http://internal.example/rules?utm_source=forum')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rules')
                ->where('auth.user', null)
                ->where('canonicalUrl', 'https://game.example/rules'));
    }

    public function test_sitemap_lists_public_pages_and_robots_points_to_it(): void
    {
        config(['app.url' => 'https://game.example']);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $body = $response->getContent();
        $this->assertIsString($body);
        $xml = simplexml_load_string($body);
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $locations = $xml->xpath('/s:urlset/s:url/s:loc');
        $this->assertIsArray($locations);
        $this->assertSame(['https://game.example/', 'https://game.example/rules'], array_map(strval(...), $locations));

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText('Sitemap: https://game.example/sitemap.xml');
    }

    public function test_homepage_bootstraps_the_client_when_ssr_is_unavailable(): void
    {
        config([
            'inertia.ssr.enabled' => true,
            'inertia.ssr.url' => 'http://ssr.test:13714',
            'inertia.ssr.ensure_bundle_exists' => false,
            'inertia.ssr.throw_on_error' => false,
        ]);
        Vite::useHotFile(storage_path('framework/testing/production-vite.hot'));
        Event::fake([SsrRenderFailed::class]);
        Http::preventStrayRequests()->fake(['http://ssr.test:13714/render' => Http::failedConnection()]);

        $body = $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Welcome'))
            ->getContent();
        $this->assertIsString($body);
        $html = HTMLDocument::createFromString($body, LIBXML_NOERROR);

        $this->assertNotNull($html->querySelector('#app:not([data-server-rendered])'));
        $this->assertNotNull($html->querySelector('head script[type="module"][src*="/build/assets/app-"]'));
        Event::assertDispatched(SsrRenderFailed::class);
    }

    #[DataProvider('publicPages')]
    #[RequiresEnvironmentVariable('TEST_PUBLIC_SSR', '1')]
    public function test_public_page_is_rendered_in_initial_html(
        string $path,
        string $title,
        string $heading,
        string $link,
    ): void {
        config(['app.url' => 'https://game.example', 'inertia.ssr.throw_on_error' => true]);
        Vite::useHotFile(storage_path('framework/testing/production-vite.hot'));

        $body = $this->get($path)->assertOk()->getContent();
        $this->assertIsString($body);
        $html = HTMLDocument::createFromString($body, LIBXML_NOERROR);

        $this->assertNotNull($html->querySelector('html[lang="ru"]'));
        $this->assertSame('https://game.example'.$path, $html->querySelector('head link[rel="canonical"]')?->getAttribute('href'));
        $this->assertStringContainsString($title, $html->title);
        $this->assertNotNull($html->querySelector('head meta[name="description"][content]'));
        $this->assertStringContainsString($heading, $html->querySelector('main h1')?->textContent ?? '');
        $this->assertNotNull($html->querySelector('main a[href="'.$link.'"]'));
        $this->assertNotNull($html->querySelector('header nav a[href="/rules"]'));
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function publicPages(): array
    {
        return [
            'home' => ['/', 'играть онлайн', 'Age of', '/rules'],
            'rules' => ['/rules', 'Правила игры', 'Правила Age of Innovation', '/register'],
        ];
    }
}
