<?php

namespace Tests\Feature;

use App\Services\StorefrontFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_the_company_page_from_the_catalog_home(): void
    {
        app(StorefrontFeatures::class)->update(false, false);
        $home = route('catalog.preview3');

        $this->get($home)->assertOk()
            ->assertSeeInOrder([
                'class="v3-tile is-violet" href="'.route('catalog.company').'"',
                'Наша компания',
            ], false)
            ->assertSee('href="'.$home.'#brands"', false);

        $this->get('/catalog3/company')->assertOk()
            ->assertSeeText('Наша компания')
            ->assertSeeText('HIBERG')
            ->assertSeeText('SIA')
            ->assertSee('href="'.$home.'"', false);
    }
}
