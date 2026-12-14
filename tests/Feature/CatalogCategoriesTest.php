<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_active_categories_are_available_from_home_and_the_category_directory(): void
    {
        for ($index = 1; $index <= 16; $index++) {
            Category::create(['name' => sprintf('Категория %02d', $index), 'is_active' => true]);
        }
        Category::create(['name' => 'Скрытая категория', 'is_active' => false]);
        foreach (['/catalog3', '/catalog/categories'] as $url) {
            $response = $this->get($url)->assertOk()->assertDontSee('Скрытая категория');
            foreach (Category::where('is_active', true)->get() as $category) {
                $response->assertSee($category->name)->assertSee(route('catalog.index', ['category' => $category->id]), false);
            }
        }
        $this->get('/catalog3')->assertSee('data-category-toggle', false)->assertDontSee('data-category-scroll', false)
            ->assertSee('href="'.route('catalog.categories').'"', false);
        $this->get('/catalog/categories')->assertSee('<h1 id="categories-title">Все категории</h1>', false)->assertDontSee('data-v3-card', false);
    }

    public function test_empty_category_directory_has_a_clear_message(): void
    {
        $this->get('/catalog/categories')->assertOk()->assertSee('Категории пока не добавлены.');
    }

    public function test_priority_controls_home_directory_and_navigation_with_alphabetic_ties(): void
    {
        $last = Category::create(['name' => 'А', 'sort_order' => 20, 'is_active' => true]);
        $second = Category::create(['name' => 'Б', 'sort_order' => 10, 'is_active' => true]);
        $first = Category::create(['name' => 'А', 'sort_order' => 10, 'is_active' => true]);
        foreach (['/catalog3', '/catalog/categories'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('categories', fn ($categories) => $categories->modelKeys() === [$first->id, $second->id, $last->id]);
        }
        $this->get('/catalog3')->assertDontSee('class="v3-category-directory"', false);
    }
}
