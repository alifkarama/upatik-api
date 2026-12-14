<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * File upload lewat disk yang diatur di config/upload.php (MinIO/S3 di produksi).
 * Kolom file di database menyimpan path di disk, atau URL lengkap untuk file lama di luar MinIO.
 */
class Upload
{
    public static function disk(): string
    {
        return config('upload.disk');
    }

    public static function store(UploadedFile $file, string $folder): string
    {
        $nama = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());

        return Storage::disk(self::disk())->putFileAs($folder, $file, $nama);
    }

    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Storage::disk(self::disk())->url($path);
    }

    public static function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk(self::disk())->delete($path);
        }
    }
}
