<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class LivewireFileUploadController extends FileUploadController
{
    public function validateAndStore($files, $disk)
    {
        if (! is_array($files)) {
            return parent::validateAndStore($files, $disk);
        }

        $files = array_map(function ($file) {
            // Livewire embeds a base64 original name in the temporary filename.
            // Linux limits each filename to 255 bytes, including that metadata.
            if (! $file instanceof UploadedFile || strlen(TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded($file)) <= 255) {
                return $file;
            }

            $extension = mb_strcut($file->getClientOriginalExtension(), 0, 16, 'UTF-8');
            $name = mb_strcut(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 120, 'UTF-8');

            return new UploadedFile(
                $file->getPathname(),
                $name.($extension !== '' ? '.'.$extension : ''),
                $file->getClientMimeType(),
                $file->getError(),
                app()->runningUnitTests(),
            );
        }, $files);

        return parent::validateAndStore($files, $disk);
    }
}
