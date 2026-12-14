<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_renders_the_storefront(): void
    {
        $this->get('/')->assertOk()->assertViewIs('catalog3.index');
    }

    public function test_legacy_homepage_addresses_redirect_to_the_homepage_with_query_parameters(): void
    {
        $query = '?utm_source=ozon&utm_medium=link';
        foreach (['/catalog3' => 301, '/catalog2' => 302] as $path => $status) {
            $this->get($path.$query)->assertStatus($status)->assertRedirect('/'.$query);
        }
    }
}
