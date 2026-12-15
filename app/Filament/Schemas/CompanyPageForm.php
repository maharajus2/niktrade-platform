<?php

namespace App\Filament\Schemas;

use App\Support\UploadLimits;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CompanyPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Верхний блок страницы «Наша компания»')
                ->schema([
                    TextInput::make('location')->label('Местоположение')->required()->maxLength(120),
                    TextInput::make('title')->label('Название страницы')->required()->maxLength(120),
                    Textarea::make('intro')->label('Вступительный текст')->required()->maxLength(2000)->columnSpanFull(),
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
                Textarea::make('description')->label('Текст карточки')->required()->maxLength(2000),
                TextInput::make('details_title')->label('Заголовок раскрывающегося списка')->required()->maxLength(120),
                Repeater::make('details')->label('Расшифровка названия')
                    ->schema([
                        TextInput::make('term')->label('Слово')->required()->maxLength(80),
                        TextInput::make('meaning')->label('Значение')->required()->maxLength(200),
                    ])->columns(2)->maxItems(15)->addActionLabel('Добавить строку'),
            ])->collapsible();
    }

    private static function image(string $name, string $label, string $hint, ?string $directory = null): FileUpload
    {
        $directory = 'company/'.($directory ?? $name);
        $pathPattern = '~\A'.preg_quote($directory, '~').'/[a-zA-Z0-9]{26}\.(?:jpg|jpeg|png|webp)\z~';

        return FileUpload::make($name)
            ->label($label)
            ->disk('public')->directory($directory)->visibility('public')
            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(UploadLimits::IMAGE_MAX_KILOBYTES)
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::ulid().'.'.$file->guessExtension())
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => preg_match($pathPattern, $file) === 1)
            ->imagePreviewHeight('150')
            ->helperText("Рекомендуется {$hint} WebP, JPG или PNG, до 15 МБ. Пустое поле возвращает исходное изображение.");
    }
}
