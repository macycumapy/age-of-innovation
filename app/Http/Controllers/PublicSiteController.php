<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use XMLWriter;

class PublicSiteController extends Controller
{
    public function home(): InertiaResponse
    {
        return $this->publicPage('Welcome', 'home');
    }

    public function rules(): InertiaResponse
    {
        return $this->publicPage('Rules', 'rules');
    }

    public function pricing(): InertiaResponse
    {
        return $this->publicPage('Pricing', 'pricing', [
            'priceMinor' => config()->integer('billing.monthly_price_minor'),
            'currency' => config()->string('billing.currency'),
        ]);
    }

    public function offer(): InertiaResponse
    {
        return $this->legalPage('offer', 'Публичная оферта', 'Условия подписки, оплаты и возврата в Age of Innovation.');
    }

    public function privacy(): InertiaResponse
    {
        return $this->legalPage('privacy', 'Политика обработки персональных данных', 'Как сервис Age of Innovation обрабатывает данные пользователей.');
    }

    public function sitemap(): Response
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $pages = ['home', 'rules', 'pricing'];
        if (config('public-site.seller') !== null) {
            $pages = [...$pages, 'offer', 'privacy'];
        }

        foreach ($pages as $routeName) {
            $xml->startElement('url');
            $xml->writeElement('loc', $this->publicUrl($routeName));
            $xml->endElement();
        }

        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $sitemapUrl = $this->publicUrl('sitemap');

        return response("User-agent: *\nDisallow:\nSitemap: {$sitemapUrl}\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function legalPage(string $routeName, string $title, string $description): InertiaResponse
    {
        abort_if(config('public-site.seller') === null, 404);

        $document = File::get(resource_path("legal/{$routeName}.md"));
        $document = str_replace('{{ site_url }}', rtrim($this->publicUrl('home'), '/'), $document);

        return $this->publicPage('LegalDocument', $routeName, [
            'title' => $title,
            'description' => $description,
            'documentHtml' => Str::markdown($document, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
        ]);
    }

    /** @param array<string, mixed> $props */
    private function publicPage(string $component, string $routeName, array $props = []): InertiaResponse
    {
        return Inertia::render($component, ['canonicalUrl' => $this->publicUrl($routeName), ...$props])
            ->withViewData('pageLocale', 'ru');
    }

    private function publicUrl(string $routeName): string
    {
        return rtrim(config()->string('app.url'), '/').route($routeName, absolute: false);
    }
}
