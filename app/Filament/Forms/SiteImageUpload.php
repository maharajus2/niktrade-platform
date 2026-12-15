<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SiteImageUpload
{
    public static function make(string $name, string $directory): FileUpload
    {
        $pathPattern = '~\A'.preg_quote($directory, '~').'/[a-zA-Z0-9]{26}\.(?:jpg|jpeg|png|webp)\z~';

        return FileUpload::make($name)
            ->disk('public')->directory($directory)->visibility('public')
            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::ulid().'.'.$file->guessExtension())
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => preg_match($pathPattern, $file) === 1);
    }
}
