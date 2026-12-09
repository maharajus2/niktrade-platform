<?php

namespace Tests\Feature;

use App\Filament\Resources\Brands\Pages\EditBrand;
use App\Models\Brand;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageBrandsTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role = 'super_admin'): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));
        $this->actingAs($user);
    }

    public function test_only_enabled_active_brands_are_displayed_in_priority_order(): void
    {
        $last = Brand::create(['name' => 'Последний', 'is_active' => true, 'homepage_enabled' => true, 'homepage_sort_order' => 20]);
        $first = Brand::create(['name' => 'Первый', 'is_active' => true, 'homepage_enabled' => true, 'homepage_sort_order' => 10]);
        Brand::create(['name' => 'Неактивный', 'is_active' => false, 'homepage_enabled' => true]);
        Brand::create(['name' => 'Только каталог', 'is_active' => true, 'homepage_enabled' => false]);
        $this->get('/catalog3')->assertOk()
            ->assertViewHas('homepageBrands', fn ($brands) => $brands->modelKeys() === [$first->id, $last->id])
            ->assertSeeInOrder(['aria-label="Первый —', 'aria-label="Последний —'], false)
            ->assertSee(route('catalog.index', ['brand' => $first->id]), false);
    }

    public function test_image_only_card_has_no_visible_text_and_remains_accessible_and_clickable(): void
    {
        $brand = Brand::create(['name' => 'Бренд баннера', 'is_active' => true, 'homepage_enabled' => true,
            'homepage_image_path' => 'brands/homepage/banner.png', 'homepage_show_text' => false,
            'homepage_title' => 'Скрытый заголовок', 'homepage_description' => 'Скрытое описание', 'homepage_url' => '/catalog?category=1']);
        $this->get('/catalog3')->assertOk()->assertSee('is-image-only', false)
            ->assertSee(Storage::disk('public')->url($brand->homepage_image_path), false)
            ->assertSee('href="/catalog?category=1"', false)->assertSee('aria-label="Бренд баннера — Смотреть товары"', false)
            ->assertDontSee('Скрытый заголовок')->assertDontSee('Скрытое описание');
        $brand->update(['homepage_show_text' => true, 'homepage_button_label' => 'Открыть коллекцию']);
        $this->get('/catalog3')->assertOk()->assertSee('Скрытый заголовок')->assertSee('Скрытое описание')->assertSee('Открыть коллекцию');
        $brand->update(['homepage_enabled' => false]);
        $this->get('/catalog3')->assertOk()->assertDontSee('id="brands"', false);
    }

    public function test_admin_can_upload_banner_save_card_and_invalid_settings_are_rejected(): void
    {
        Storage::fake('public');
        $this->login();
        $brand = Brand::create(['name' => 'Бренд', 'is_active' => true]);
        $upload = UploadedFile::fake()->createWithContent('banner.png', file_get_contents(public_path('images/logo-icon.png')));
        Livewire::test(EditBrand::class, ['record' => $brand->id])->fillForm([
            'homepage_enabled' => true, 'homepage_show_text' => false, 'homepage_image_path' => $upload,
            'homepage_title' => 'Заголовок', 'homepage_description' => 'Описание', 'homepage_url' => '/catalog',
            'homepage_button_label' => 'Открыть', 'homepage_sort_order' => 5, 'homepage_theme' => 'purple',
        ])->call('save')->assertHasNoFormErrors();
        $brand->refresh();
        $this->assertTrue($brand->homepage_enabled);
        $this->assertFalse($brand->homepage_show_text);
        $this->assertSame(5, $brand->homepage_sort_order);
        $this->assertSame('Бренд', $brand->name);
        Storage::disk('public')->assertExists($brand->homepage_image_path);
        Livewire::test(EditBrand::class, ['record' => $brand->id])->fillForm([
            'homepage_image_path' => [], 'homepage_show_text' => false, 'homepage_url' => 'javascript:alert(1)', 'homepage_sort_order' => -1,
        ])->call('save')->assertHasFormErrors(['homepage_image_path' => 'required', 'homepage_url' => 'regex', 'homepage_sort_order' => 'min']);
        $this->assertSame('/catalog', $brand->fresh()->homepage_url);
    }

    public function test_read_only_admin_cannot_edit_brand_cards(): void
    {
        $this->login('admin');
        $brand = Brand::create(['name' => 'Бренд']);
        Livewire::test(EditBrand::class, ['record' => $brand->id])->assertForbidden();
    }
}
