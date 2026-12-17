<?php

namespace App\Services\Uploads;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores validated images on the public disk.
 *
 * Security (defense note):
 *  - Type and size are validated by the Form Request before we get here.
 *  - We re-check the real MIME type from the file contents.
 *  - The stored name is random; the user's filename is never used, so no
 *    path tricks ("../../") or double extensions ("photo.php.jpg").
 *  - The extension comes from the detected MIME type, not from the user.
 */
class ImageUploadService
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function store(UploadedFile $file, string $directory): string
    {
        $mime = $file->getMimeType();

        if (! isset(self::ALLOWED[$mime]) || @getimagesize($file->getRealPath()) === false) {
            throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
        }

        $name = Str::random(40).'.'.self::ALLOWED[$mime];

        $path = $file->storeAs($directory, $name, 'public');
        if ($path === false) {
            throw new RuntimeException('The image could not be saved.');
        }

        return $path;
    }

    public function replace(?string $oldPath, UploadedFile $file, string $directory): string
    {
        $new = $this->store($file, $directory);
        $this->delete($oldPath);

        return $new;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
