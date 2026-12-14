<?php

namespace Tests\Feature;

use App\Services\StorefrontFeatures;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OzonStorefrontLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_the_same_ozon_seller_from_both_storefront_pages(): void
    {
        app(StorefrontFeatures::class)->update(false, false);
        $sellerUrl = 'https://www.ozon.ru/seller/hermes-industry-zavod-proizvoditel/';
        $pages = [
            '/' => 'Перейти в каталог OZON',
            '/catalog3' => 'Купить наши продукты на OZON',
        ];

        foreach ($pages as $page => $label) {
            $response = $this->get($page)->assertOk();
            $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
            $link = $document->querySelector('a[href="'.$sellerUrl.'"]');
            $this->assertNotNull($link, "На странице {$page} отсутствует ссылка на продавца OZON.");

            $this->assertSame($label, Str::squish($link->textContent));
            $this->assertSame('_blank', $link->getAttribute('target'));
            $rel = preg_split('/\s+/', trim($link->getAttribute('rel')));
            $this->assertContains('noopener', $rel);
            $this->assertContains('noreferrer', $rel);
        }
    }
}
