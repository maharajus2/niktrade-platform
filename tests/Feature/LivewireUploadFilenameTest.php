<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Tests\TestCase;

class LivewireUploadFilenameTest extends TestCase
{
    public function test_long_cyrillic_names_fit_linux_and_preserve_image_contents(): void
    {
        Storage::fake('tmp-for-tests');
        config(['livewire.temporary_file_upload.disk' => 'local']);
        foreach ([
            'HIBERG HOME Антиналёт Средство для удаления ржавчины и известкового налёта спрей 500 мл (оборот).png',
            'HIBERG PROFESSIONAL VERASID НW01 Средство для удаления ржавчины и известкового налёта спрей 500 мл (оборот).png',
            'short.png',
        ] as $name) {
            $file = UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aXioAAAAASUVORK5CYII='));
            $response = $this->post(URL::temporarySignedRoute('livewire.upload-file', now()->addMinute()), ['files' => [$file]])->assertOk();
            $path = $response->json('paths.0');
            $this->assertIsString($path);
            $this->assertLessThanOrEqual(255, strlen(basename($path)));
            $stored = TemporaryUploadedFile::createFromLivewire($path);
            $this->assertSame('image/png', $stored->getMimeType());
            $this->assertSame(hash_file('sha256', $file->getPathname()), hash_file('sha256', $stored->getRealPath()));
            $this->assertTrue(mb_check_encoding($stored->getClientOriginalName(), 'UTF-8'));
            if ($name === 'short.png') {
                $this->assertSame($name, $stored->getClientOriginalName());
            }
        }
    }

    public function test_upload_still_requires_a_signed_url_and_valid_files(): void
    {
        $this->post('/livewire/upload-file', ['files' => []])->assertUnauthorized();
        $this->expectException(ValidationException::class);
        app(FileUploadController::class)->validateAndStore([UploadedFile::fake()->create('too-large.png', 21 * 1024, 'image/png')], 'tmp-for-tests');
    }
}
