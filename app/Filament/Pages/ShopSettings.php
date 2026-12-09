<?php

namespace App\Filament\Pages;

use App\Services\StorefrontFeatures;
use BackedEnum;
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

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function mount(StorefrontFeatures $features): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill($features->values());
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
}
