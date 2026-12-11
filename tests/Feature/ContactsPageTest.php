<?php

namespace Tests\Feature;

use App\Services\StorefrontFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_are_public_in_showcase_mode_and_linked_from_the_catalog(): void
    {
        app(StorefrontFeatures::class)->update(false, false);
        $this->get(route('contacts'))->assertOk()
            ->assertSee('ООО «Никтрейд»')->assertSee(config('company.address'))
            ->assertSee('Юридический адрес')->assertSee('Адрес производства')
            ->assertSee('249035, Калужская область, г. Обнинск, Пяткинский проезд, д. 14.')
            ->assertSee('https://yandex.ru/map-widget/v1/', false)
            ->assertSee('title="Карта производства: Обнинск, Пяткинский проезд, 14"', false)
            ->assertSee('https://yandex.ru/maps/?text='.rawurlencode(config('company.production.address')), false)
            ->assertSee('8 (800) 101-79-20')->assertSee('href="tel:+78001017920"', false)
            ->assertSee('href="mailto:info@niktrade.ru"', false)->assertSee('href="https://niktrade.ru"', false)
            ->assertSee('aria-current="page"', false)->assertSee('css/contacts.css', false)
            ->assertDontSee('8 (800) 555-35-35');
        $this->get('/catalog3')->assertOk()->assertSee('href="'.route('contacts').'"', false)
            ->assertSee(config('company.phone'))->assertDontSee('8 (800) 555-35-35');
    }
}
