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
        $welcome = HTMLDocument::createFromString($this->get('/')->assertOk()->getContent(), LIBXML_NOERROR);
        $catalog = HTMLDocument::createFromString($this->get('/catalog3')->assertOk()->getContent(), LIBXML_NOERROR);

        foreach ([
            [$welcome, '.hero-actions', 'Перейти в каталог OZON'],
            [$catalog, '.v3-top-row', 'Смотреть на Ozon'],
            [$catalog, '.v3-tiles', 'Купить наши продукты на OZON'],
        ] as [$document, $container, $label]) {
            $link = $document->querySelector($container.' a[href="'.$sellerUrl.'"]');
            $this->assertNotNull($link, "Отсутствует ссылка «{$label}».");
            $this->assertSame($label, Str::squish($link->textContent));
            $this->assertSame('_blank', $link->getAttribute('target'));
            $rel = preg_split('/\s+/', trim($link->getAttribute('rel')));
            $this->assertContains('noopener', $rel);
            $this->assertContains('noreferrer', $rel);
        }

        $nav = $catalog->querySelector('nav[aria-label="Основная навигация"]');
        $this->assertNotNull($nav);
        $this->assertStringNotContainsString('Доставка и оплата', $nav->textContent);
    }
}
