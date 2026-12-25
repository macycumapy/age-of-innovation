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
    private const array SELLER = [
        'name' => 'Тестовый продавец',
        'inn' => '000000000000',
        'city' => 'Тестовый город',
        'phone' => '+70000000000',
    ];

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

    public function test_guest_sees_the_configured_monthly_price(): void
    {
        $this->withoutVite();
        config([
            'app.url' => 'https://age-of-innovation.ru',
            'billing.monthly_price_minor' => 42_500,
            'public-site.support_email' => 'support@example.test',
            'public-site.seller' => null,
            'inertia.ssr.enabled' => false,
        ]);

        $this->get('http://internal.example/pricing?utm_source=forum')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pricing')
                ->where('auth.user', null)
                ->where('canonicalUrl', 'https://age-of-innovation.ru/pricing')
                ->where('priceMinor', 42_500)
                ->where('currency', 'RUB')
                ->where('publicSite.supportEmail', 'support@example.test')
                ->where('publicSite.seller', null));
    }

    public function test_legal_pages_are_unavailable_until_published(): void
    {
        $this->withoutVite();
        config(['public-site.seller' => null, 'inertia.ssr.enabled' => false]);

        $this->get('/offer')->assertNotFound();
        $this->get('/privacy')->assertNotFound();
    }

    public function test_published_legal_pages_and_seller_details_are_public(): void
    {
        $this->withoutVite();
        config([
            'app.url' => 'https://game.example/',
            'public-site.seller' => self::SELLER,
            'inertia.ssr.enabled' => false,
        ]);

        foreach ([
            '/offer' => ['Публичная оферта', '<h2>Отказ от услуги и возврат</h2>'],
            '/privacy' => ['Политика обработки персональных данных', '<h2>Какие данные и для чего обрабатываются</h2>'],
        ] as $path => [$title, $heading]) {
            $this->get($path)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('LegalDocument')
                    ->where('auth.user', null)
                    ->where('canonicalUrl', 'https://game.example'.$path)
                    ->where('title', $title)
                    ->where('publicSite.seller', self::SELLER)
                    ->where('documentHtml', fn (string $html): bool => str_contains($html, $heading)
                        && str_contains($html, '<a href="https://game.example">https://game.example</a>')
                        && ! str_contains($html, 'Черновик')));
        }

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>https://game.example/offer</loc>', false)
            ->assertSee('<loc>https://game.example/privacy</loc>', false);
    }

    public function test_sitemap_lists_public_pages_and_robots_points_to_it(): void
    {
        config(['app.url' => 'https://game.example', 'public-site.seller' => null]);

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
        $this->assertSame(['https://game.example/', 'https://game.example/rules', 'https://game.example/pricing'], array_map(strval(...), $locations));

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
        ?string $link,
    ): void {
        config([
            'app.url' => 'https://game.example',
            'public-site.seller' => self::SELLER,
            'public-site.support_email' => 'support@example.test',
            'inertia.ssr.throw_on_error' => true,
        ]);
        Vite::useHotFile(storage_path('framework/testing/production-vite.hot'));

        $body = $this->get($path)->assertOk()->getContent();
        $this->assertIsString($body);
        $html = HTMLDocument::createFromString($body, LIBXML_NOERROR);

        $this->assertNotNull($html->querySelector('html[lang="ru"]'));
        $this->assertSame('https://game.example'.$path, $html->querySelector('head link[rel="canonical"]')?->getAttribute('href'));
        $this->assertStringContainsString($title, $html->title);
        $this->assertNotNull($html->querySelector('head meta[name="description"][content]'));
        $this->assertStringContainsString($heading, $html->querySelector('main h1')?->textContent ?? '');
        if ($link !== null) {
            $this->assertNotNull($html->querySelector('main a[href="'.$link.'"]'));
        }
        $this->assertNotNull($html->querySelector('header nav a[href="/rules"]'));
        $this->assertNotNull($html->querySelector('header nav a[href="/pricing"]'));
        $this->assertNotNull($html->querySelector('footer a[href="/offer"]'));
        $this->assertNotNull($html->querySelector('footer a[href="/privacy"]'));
        $this->assertNotNull($html->querySelector('footer a[href="mailto:support@example.test"]'));
        $this->assertNotNull($html->querySelector('footer a[href="tel:+70000000000"]'));
    }

    /** @return array<string, array{string, string, string, ?string}> */
    public static function publicPages(): array
    {
        return [
            'home' => ['/', 'играть онлайн', 'Age of', '/rules'],
            'rules' => ['/rules', 'Правила игры', 'Правила Age of Innovation', '/register'],
            'pricing' => ['/pricing', 'Тариф', 'Тариф', '/register'],
            'offer' => ['/offer', 'Публичная оферта', 'Публичная оферта', null],
            'privacy' => ['/privacy', 'Политика обработки персональных данных', 'Политика обработки персональных данных', null],
        ];
    }
}
