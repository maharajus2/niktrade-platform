<?php

namespace App\Filament\Pages;

use App\Filament\Forms\SiteImageUpload;
use App\Filament\Schemas\CompanyPageForm;
use App\Models\StorefrontSetting;
use App\Services\StorefrontFeatures;
use App\Support\CompanyCopy;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ShopSettings extends Page
{
    protected string $view = 'filament.pages.shop-settings';

    protected static ?string $title = 'Настройки магазина';

    protected static ?string $navigationLabel = 'Настройки магазина';

    protected static string|\UnitEnum|null $navigationGroup = 'Управление сайтом';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public ?array $data = [];

    public ?array $productionData = [];

    public ?array $companyData = [];

    public ?array $brandingData = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function mount(StorefrontFeatures $features): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill($features->values());
        $settings = $features->settings();
        $production = $settings->companyProduction();
        $production['production_description'] = CompanyCopy::html($production['production_description'], $production['production_description_html']);
        unset($production['production_description_html']);
        $this->productionForm->fill($production);

        $company = $settings->companyPage();
        $company['intro'] = CompanyCopy::html($company['intro'], $company['intro_html'] ?? null);
        foreach (['hiberg', 'sia'] as $brand) {
            $company[$brand]['description'] = CompanyCopy::html($company[$brand]['description'], $company[$brand]['description_html'] ?? null);
        }
        $this->companyForm->fill($company);
        $this->brandingForm->fill($settings->only(['logo_path', 'favicon_path']));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Доступность магазина')
                ->description('Изменения действуют для всего сайта. Корзины, заказы и код продаж сохраняются.')
                ->schema([
                    Toggle::make('sales_enabled')->label('Включить продажи')->rules(['boolean'])
                        ->helperText('Если выключено, товары доступны для просмотра без цен. Вход, регистрация и личный кабинет покупателя, корзина и оформление заказов недоступны, включая покупки в бизнес-портале.'),
                    Toggle::make('business_enabled')->label('Включить портал для бизнеса')->rules(['boolean'])
                        ->helperText('Управляет ссылками на портал и доступом к его страницам. Для оформления бизнес-заявок также должны быть включены продажи.'),
                ]),
        ])->statePath('data');
    }

    public function save(StorefrontFeatures $features): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $features->update((bool) $data['sales_enabled'], (bool) $data['business_enabled']);
        Notification::make()->title('Настройки магазина сохранены')->success()->send();
    }

    public function brandingForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Логотип и иконка сайта')
                ->schema([
                    SiteImageUpload::make('logo_path', 'branding/logo')
                        ->label('Логотип сайта')->maxSize(2048)->imagePreviewHeight('100')
                        ->helperText('Рекомендуется 1187 × 290 px или пропорция около 4:1. WebP, PNG или JPG, до 2 МБ. Для прозрачного фона используйте WebP или PNG. Пустое поле возвращает исходный логотип.'),
                    SiteImageUpload::make('favicon_path', 'branding/favicon')
                        ->label('Иконка вкладки (favicon)')->acceptedFileTypes(['image/png'])->maxSize(512)
                        ->rules(['dimensions:ratio=1/1'])->imagePreviewHeight('100')
                        ->helperText('Квадратный PNG, рекомендуется 64 × 64 px, до 512 КБ. Пустое поле сбрасывает иконку.'),
                ])->columns(2),
        ])->statePath('brandingData');
    }

    public function saveBranding(StorefrontFeatures $features): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->brandingForm->getState();

        $features->updateBranding($data['logo_path'], $data['favicon_path']);

        Notification::make()->title('Логотип и иконка сохранены')->success()->send();
    }

    public function productionForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Описание производства')
                ->schema([
                    Textarea::make('production_title')->label('Заголовок')->rows(2)->required()->maxLength(255),
                    CompanyPageForm::copy('production_description', 'Текст о производстве', 10000),
                ]),
        ])->statePath('productionData');
    }

    public function saveProduction(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->productionForm->getState();
        $data['production_description_html'] = $data['production_description'];
        $data['production_description'] = CompanyCopy::text($data['production_description_html']);

        StorefrontSetting::upsert(
            [['id' => 1, 'sales_enabled' => false, 'business_enabled' => false, ...$data]],
            ['id'],
            ['production_title', 'production_description', 'production_description_html'],
        );

        Notification::make()->title('Описание производства сохранено')->success()->send();
    }

    public function companyForm(Schema $schema): Schema
    {
        return CompanyPageForm::configure($schema)->statePath('companyData');
    }

    public function saveCompany(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->companyForm->getState();
        $data['intro_html'] = $data['intro'];
        $data['intro'] = CompanyCopy::text($data['intro_html']);
        foreach (['hiberg', 'sia'] as $brand) {
            $data[$brand]['description_html'] = $data[$brand]['description'];
            $data[$brand]['description'] = CompanyCopy::text($data[$brand]['description_html']);
        }

        StorefrontSetting::upsert(
            [[
                'id' => 1,
                'sales_enabled' => false,
                'business_enabled' => false,
                'company_page_content' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]],
            ['id'],
            ['company_page_content'],
        );

        Notification::make()->title('Страница компании сохранена')->success()->send();
    }
}
