<?php

namespace Tests\Feature;

use App\Filament\Pages\ShopSettings;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Contractor;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\StorefrontSetting;
use App\Models\User;
use App\Services\StorefrontFeatures;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StorefrontFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/test.png', 'fixture');
        $product = Product::create([
            'name' => 'Тестовый товар', 'slug' => 'feature-product', 'price' => 1099,
            'is_active' => true, 'availability_status' => 'in_stock',
            'brand_id' => Brand::create(['name' => 'Бренд'])->id,
            'category_id' => Category::create(['name' => 'Категория', 'is_active' => true])->id,
            'product_type_id' => ProductType::create(['name' => 'Тип'])->id,
        ]);
        $product->images()->create(['file_path' => 'products/test.png', 'is_main' => true]);

        return $product;
    }

    private function features(bool $sales, bool $business): void
    {
        app(StorefrontFeatures::class)->update($sales, $business);
    }

    public function test_disabled_store_is_browse_only_in_home_catalog_product_and_search(): void
    {
        $product = $this->product();
        $this->features(false, false);
        foreach (['/', '/catalog', '/catalog/'.$product->slug] as $url) {
            $response = $this->get($url)->assertOk()->assertDontSee('1 099')->assertDontSee('class="v3-price"', false)->assertDontSee('class="nik-product-price"', false)
                ->assertDontSee('data-v3-add-form', false)->assertDontSee('id="v3Dock"', false)
                ->assertDontSee('data-biz-link', false)->assertDontSee('aria-label="Корзина"', false)
                ->assertDontSee('href="'.route('customer.login').'"', false)
                ->assertDontSee('href="'.route('customer.account').'"', false);
            if ($url !== '/catalog/'.$product->slug) {
                $response->assertSee('Подробнее')->assertSee(route('catalog.show', $product->slug), false);
            }
        }
        $this->getJson('/search/suggest?q=Тестовый')->assertOk()->assertJsonPath('items.0.add_url', null)->assertJsonPath('items.0.price', null);
        $this->features(true, true);
        $this->get('/catalog/'.$product->slug)->assertOk()->assertSee('1 099');
        $this->getJson('/search/suggest?q=Тестовый')->assertOk()->assertJsonPath('items.0.price', '1 099 ₽');
    }

    public function test_stale_cart_checkout_and_direct_mutations_are_blocked_without_losing_cart_data(): void
    {
        $product = $this->product();
        $this->postJson(route('cart.add', $product->slug))->assertOk();
        $item = CartItem::sole();
        $this->withCookie(config('session.cookie'), $item->cart->session_id);
        $before = $item->getAttributes();
        $this->features(false, true);
        $this->postJson(route('cart.add', $product->slug))->assertForbidden();
        $this->patchJson(route('cart.items.update', $item), ['quantity' => 5])->assertForbidden();
        $this->deleteJson(route('cart.items.destroy', $item))->assertForbidden();
        $this->postJson('/checkout', [])->assertForbidden();
        $this->getJson('/cart/state')->assertForbidden();
        $this->get('/cart')->assertRedirect(route('catalog.preview3'));
        $this->get('/checkout')->assertRedirect(route('catalog.preview3'));
        $this->assertSame($before, $item->fresh()->getAttributes());
        $this->assertDatabaseCount('orders', 0);
        $this->features(true, true);
        $this->postJson(route('cart.add', $product->slug))->assertOk();
        $this->assertSame(2, (int) CartItem::sum('quantity'));
    }

    public function test_business_portal_is_gated_for_get_login_and_registration(): void
    {
        $this->features(true, false);
        foreach (['/business', '/business/cart', '/business/catalog'] as $url) {
            $this->get($url)->assertRedirect(route('catalog.preview3'));
        }
        $this->postJson('/business/login', [])->assertForbidden();
        $this->postJson('/business/register', [])->assertForbidden();
        $this->get('/')->assertOk()->assertSee('aria-label="Корзина"', false)->assertDontSee('data-biz-link', false);
        $this->features(true, true);
        $this->get('/business')->assertOk();
    }

    public function test_enabled_business_portal_can_be_browse_only_when_sales_are_off(): void
    {
        $product = $this->product();
        $contractor = Contractor::create([
            'company_name' => 'Тестовая компания', 'inn' => '7707083893', 'kpp' => '770701001',
            'contact_name' => 'Тест', 'phone' => '9000000000', 'email' => 'features@example.test',
            'password' => 'fixture-password',
        ]);
        $this->actingAs($contractor, 'business');
        $this->features(false, true);
        $this->get('/business/catalog')->assertOk()->assertSee('Подробнее')->assertDontSee('data-biz-add-form', false)->assertDontSee('1 099');
        $this->get('/business/catalog/'.$product->slug)->assertOk()->assertDontSee('data-biz-add-form', false)->assertDontSee('1 099');
        $this->postJson('/business/cart/items', ['product_id' => $product->id])->assertForbidden();
        $this->postJson('/business/requests', [])->assertForbidden();
        $this->get('/business/cart')->assertRedirect(route('business.catalog'));
        $this->assertDatabaseCount('business_requests', 0);
        $this->features(true, true);
        $this->postJson('/business/cart/items', ['product_id' => $product->id])->assertOk();
    }

    public function test_admin_can_toggle_features_and_frontend_changes_without_deployment(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($user);
        Livewire::test(ShopSettings::class)->fillForm(['sales_enabled' => false, 'business_enabled' => false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertFalse(StorefrontSetting::findOrFail(1)->sales_enabled);
        $this->get('/')->assertOk()->assertDontSee('data-biz-link', false)->assertDontSee('aria-label="Корзина"', false);
        Livewire::test(ShopSettings::class)->fillForm(['sales_enabled' => true, 'business_enabled' => true])
            ->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertOk()->assertSee('data-biz-link', false)->assertSee('aria-label="Корзина"', false);
    }

    public function test_ordinary_staff_cannot_change_storefront_settings(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Livewire::test(ShopSettings::class)->assertForbidden();
        $this->assertTrue(StorefrontSetting::findOrFail(1)->sales_enabled);
    }

    public function test_admin_can_replace_and_reset_storefront_branding(): void
    {
        Storage::fake('public');
        $this->features(false, true);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        $logo = file_get_contents(public_path('images/logont.png'));
        $icon = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=');
        Livewire::test(ShopSettings::class)
            ->fillForm(['favicon_path' => UploadedFile::fake()->createWithContent('wide.png', $logo)], 'brandingForm')
            ->call('saveBranding')
            ->assertHasFormErrors(['favicon_path'], 'brandingForm');

        Livewire::test(ShopSettings::class)
            ->fillForm([
                'logo_path' => UploadedFile::fake()->createWithContent('logo.png', $logo),
                'favicon_path' => UploadedFile::fake()->createWithContent('icon.png', $icon),
            ], 'brandingForm')
            ->call('saveBranding')
            ->assertHasNoFormErrors([], 'brandingForm');

        $settings = StorefrontSetting::findOrFail(1);
        $disk = Storage::disk('public');
        $disk->assertExists([$settings->logo_path, $settings->favicon_path]);
        $this->assertFalse($settings->sales_enabled);
        $this->assertTrue($settings->business_enabled);

        foreach (['/', '/business'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('src="'.$disk->url($settings->logo_path).'"', false)
                ->assertSee('rel="icon" type="image/png" href="'.$disk->url($settings->favicon_path).'"', false);
        }

        Livewire::test(ShopSettings::class)
            ->fillForm(['logo_path' => null, 'favicon_path' => null], 'brandingForm')
            ->call('saveBranding')
            ->assertHasNoFormErrors([], 'brandingForm');

        $this->get('/')->assertOk()
            ->assertSee(asset('images/logont.png'))
            ->assertDontSee('rel="icon"', false);
    }

    public function test_missing_settings_row_fails_closed(): void
    {
        StorefrontSetting::query()->delete();
        $this->assertFalse(app(StorefrontFeatures::class)->salesEnabled());
        $this->assertFalse(app(StorefrontFeatures::class)->businessEnabled());
    }

    public function test_customer_login_registration_and_account_are_closed_in_showcase_mode(): void
    {
        $this->features(false, false);
        foreach (['/login', '/register', '/account', '/account/orders', '/account/addresses', '/account/profile/edit'] as $url) {
            $this->get($url)->assertRedirect(route('catalog.preview3'));
        }
        $this->postJson('/login', [])->assertForbidden();
        $this->postJson('/register', [])->assertForbidden();
        $this->assertDatabaseCount('customers', 0);

        $customer = Customer::create(['first_name' => 'Покупатель', 'email' => 'showcase@example.test', 'password' => 'fixture-password', 'is_active' => true]);
        $this->actingAs($customer, 'customer');
        $this->get('/account')->assertRedirect(route('catalog.preview3'));
        $this->patchJson('/account/profile', ['first_name' => 'Изменено'])->assertForbidden();
        $this->postJson('/account/addresses', [])->assertForbidden();
        $this->postJson('/account/phone-verification/request-code', [])->assertForbidden();
        $this->assertSame('Покупатель', $customer->fresh()->first_name);
        $this->assertDatabaseCount('customers', 1);

        $this->post(route('customer.logout'))->assertRedirect(route('catalog.index'));
        $this->assertGuest('customer');
        $this->features(true, false);
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/')->assertOk()->assertSee('href="'.route('customer.login').'"', false);
    }
}
