<?php

namespace Tests\Feature;

use App\Filament\Pages\ShopSettings;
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

        $this->get('/catalog3/company?utm_source=legacy')
            ->assertStatus(301)->assertRedirect('/company?utm_source=legacy');

        $this->get('/company')->assertOk()
            ->assertSeeText('Наша компания')
            ->assertSeeText('Наша лаборатория и производство находятся в Обнинске')
            ->assertSeeText('HIBERG')
            ->assertSeeText('SIA')
            ->assertSee('href="'.$home.'"', false);
    }

    public function test_admin_can_edit_production_copy_independently_of_storefront_features(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        StorefrontSetting::whereKey(1)->update([
            'production_description' => "Первый абзац\n<strong>Обычный текст</strong>",
        ]);
        app(StorefrontFeatures::class)->update(false, true);
        $this->get('/company')->assertOk()->assertSee('<p>&lt;strong&gt;Обычный текст&lt;/strong&gt;</p>', false);

        Livewire::test(ShopSettings::class)
            ->assertFormSet(['production_description' => '<p>Первый абзац</p><p>&lt;strong&gt;Обычный текст&lt;/strong&gt;</p>'], 'productionForm')
            ->fillForm(['production_title' => ''], 'productionForm')
            ->call('saveProduction')
            ->assertHasFormErrors(['production_title' => 'required'], 'productionForm')
            ->fillForm([
                'production_title' => 'Наш завод',
                'production_description' => '<p style="width: 8000px">Первый абзац</p><ul><li><strong>Второй абзац</strong></li></ul>',
            ], 'productionForm')
            ->call('saveProduction')
            ->assertHasNoFormErrors([], 'productionForm');

        $this->assertDatabaseHas('storefront_settings', [
            'id' => 1,
            'sales_enabled' => false,
            'business_enabled' => true,
            'production_description' => "Первый абзац\nВторой абзац",
        ]);
        $this->get('/company')->assertOk()
            ->assertSeeText('Наш завод')
            ->assertSee('<p>Первый абзац</p>', false)
            ->assertSee('<ul><li><p><strong>Второй абзац</strong></p></li></ul>', false)
            ->assertDontSee('width: 8000px', false);
    }

    public function test_admin_can_edit_and_clear_company_page_images(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);

        Livewire::test(ShopSettings::class)
            ->fillForm([
                'title' => 'О нашей компании',
                'intro' => '<p>Вступление с &lt;кавычками&gt; и "текстом".</p>',
                'laboratory_image' => UploadedFile::fake()->createWithContent(
                    'laboratory.webp',
                    file_get_contents(public_path('images/company/laboratory.webp')),
                ),
                'sia.title' => 'Новая карточка SIA',
            ], 'companyForm')
            ->call('saveCompany')
            ->assertHasNoFormErrors([], 'companyForm');

        $content = StorefrontSetting::findOrFail(1)->company_page_content;
        $image = $content['laboratory_image'];
        $this->assertMatchesRegularExpression('~^company/laboratory_image/[a-zA-Z0-9]{26}\.webp$~', $image);
        Storage::disk('public')->assertExists($image);

        $this->get('/company')->assertOk()
            ->assertSeeText('О нашей компании')
            ->assertSeeText('Новая карточка SIA')
            ->assertSee('<meta name="description" content="Вступление с &lt;кавычками&gt; и &quot;текстом&quot;.">', false)
            ->assertSee(Storage::disk('public')->url($image))
            ->assertSee(asset('images/company/production.webp'));

        Livewire::test(ShopSettings::class)
            ->call('saveCompany')
            ->assertHasNoFormErrors([], 'companyForm')
            ->fillForm(['laboratory_image' => null], 'companyForm')
            ->call('saveCompany')
            ->assertHasNoFormErrors([], 'companyForm');

        $this->get('/company')->assertOk()->assertSee(asset('images/company/laboratory.webp'));
    }
}
