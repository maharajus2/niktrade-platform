<?php

namespace App\Filament\Schemas;

use App\Filament\Forms\SiteImageUpload;
use App\Support\CompanyCopy;
use App\Support\UploadLimits;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompanyPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Верхний блок страницы «Наша компания»')
                ->schema([
                    TextInput::make('location')->label('Местоположение')->required()->maxLength(120),
                    TextInput::make('title')->label('Название страницы')->required()->maxLength(120),
                    self::copy('intro', 'Вступительный текст', 2000)->columnSpanFull(),
                    TextInput::make('catalog_label')->label('Текст кнопки каталога')->required()->maxLength(80)->columnSpanFull(),
                    self::image('laboratory_image', 'Фото лаборатории', '697 × 790 px. Вертикальный кадр, важные детали ближе к центру.'),
                    self::image('production_image', 'Фото производства', '698 × 790 px. Вертикальный кадр, важные детали ближе к центру.'),
                    TextInput::make('laboratory_alt')->label('Описание фото лаборатории')->required()->maxLength(200),
                    TextInput::make('production_alt')->label('Описание фото производства')->required()->maxLength(200),
                ])->columns(2),
            Section::make('Карточки брендов')
                ->schema([
                    TextInput::make('brands_title')->label('Заголовок блока брендов')->required()->maxLength(120),
                    self::brand('hiberg', 'HIBERG', '480 × 158 px'),
                    self::brand('sia', 'SIA', '387 × 180 px'),
                ]),
        ]);
    }

    private static function brand(string $key, string $label, string $size): Section
    {
        return Section::make($label)
            ->statePath($key)
            ->schema([
                self::image('logo', "Логотип {$label}", "{$size}. Для прозрачного фона используйте WebP или PNG.", "{$key}-logo"),
                TextInput::make('logo_alt')->label('Описание логотипа')->required()->maxLength(120),
                TextInput::make('title')->label('Заголовок карточки')->required()->maxLength(120),
                self::copy('description', 'Текст карточки', 2000),
                TextInput::make('details_title')->label('Заголовок раскрывающегося списка')->required()->maxLength(120),
                Repeater::make('details')->label('Расшифровка названия')
                    ->schema([
                        TextInput::make('term')->label('Слово')->required()->maxLength(80),
                        TextInput::make('meaning')->label('Значение')->required()->maxLength(200),
                    ])->columns(2)->maxItems(15)->addActionLabel('Добавить строку'),
            ])->collapsible();
    }

    public static function copy(string $name, string $label, int $maxLength): RichEditor
    {
        return RichEditor::make($name)
            ->label($label)
            ->toolbarButtons([
                ['bold', 'italic', 'link'],
                ['bulletList', 'orderedList'],
                ['undo', 'redo', 'clearFormatting'],
            ])
            ->required()->maxLength($maxLength)
            ->dehydrateStateUsing(fn (string $state): string => CompanyCopy::sanitize($state))
            ->helperText('Enter — новый абзац. Shift+Enter — перенос строки.');
    }

    private static function image(string $name, string $label, string $hint, ?string $directory = null): FileUpload
    {
        return SiteImageUpload::make($name, 'company/'.($directory ?? $name))
            ->label($label)
            ->maxSize(UploadLimits::IMAGE_MAX_KILOBYTES)
            ->imagePreviewHeight('150')
            ->helperText("Рекомендуется {$hint} WebP, JPG или PNG, до 15 МБ. Пустое поле возвращает исходное изображение.");
    }
}
