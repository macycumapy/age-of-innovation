<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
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

    public function sitemap(): Response
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach (['home', 'rules'] as $routeName) {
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

    private function publicPage(string $component, string $routeName): InertiaResponse
    {
        return Inertia::render($component, ['canonicalUrl' => $this->publicUrl($routeName)])
            ->withViewData('pageLocale', 'ru');
    }

    private function publicUrl(string $routeName): string
    {
        return rtrim(config()->string('app.url'), '/').route($routeName, absolute: false);
    }
}
