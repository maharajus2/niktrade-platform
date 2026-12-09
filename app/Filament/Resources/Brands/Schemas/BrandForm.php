<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Support\UploadLimits;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(255),

                TextInput::make('country')
                    ->label('Страна')
                    ->maxLength(255),

                Toggle::make('is_active')
                    ->label('Активен')
                    ->default(true),

                Section::make('Карточка «Наши бренды» на главной')
                    ->description('Настройки меняют только карточку на главной, не название бренда в каталоге.')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('homepage_enabled')->label('Показывать на главной')->default(false),
                        TextInput::make('homepage_sort_order')->label('Порядок показа')
                            ->integer()->minValue(0)->maxValue(2147483647)->required()->default(0)
                            ->helperText('Меньше число — раньше карточка.'),
                        FileUpload::make('homepage_image_path')->label('Готовый баннер с фоном')
                            ->disk('public')->directory('brands/homepage')->visibility('public')
                            ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->required(fn (Get $get): bool => ! $get('homepage_show_text'))
                            ->maxSize(UploadLimits::IMAGE_MAX_KILOBYTES)->imagePreviewHeight('160')
                            ->openable()->downloadable()
                            ->helperText('PNG/JPG/WebP до 15 МБ. Рекомендуется 1440×420 px. Без текста баннер показывается целиком, с сохранением пропорций. Если надписи уже нарисованы на картинке, выключите текст ниже.'),
                        Toggle::make('homepage_show_text')->label('Показывать текст поверх карточки')->default(true)->live()
                            ->helperText('Выключите, чтобы убрать заголовок, описание и надпись «Смотреть товары». Для этого загрузите готовый баннер.'),
                        TextInput::make('homepage_title')->label('Заголовок карточки')->maxLength(255)
                            ->helperText('Если пусто — название бренда.'),
                        TextInput::make('homepage_description')->label('Описание карточки')->maxLength(255),
                        TextInput::make('homepage_button_label')->label('Надпись ссылки')->maxLength(255)
                            ->helperText('Если пусто — «Смотреть товары».'),
                        TextInput::make('homepage_url')->label('Ссылка карточки')->maxLength(2048)
                            ->rules(['nullable', 'regex:~^(?:/(?!/)|https?://)~i'])
                            ->helperText('Если пусто — товары этого бренда. Своя ссылка должна начинаться с /, https:// или http://.'),
                        Select::make('homepage_theme')->label('Цвет фона без баннера')
                            ->options(['blue' => 'Синий', 'green' => 'Зелёный', 'purple' => 'Фиолетовый'])
                            ->required()->default('blue')->in(['blue', 'green', 'purple']),
                    ]),
            ]);
    }
}
