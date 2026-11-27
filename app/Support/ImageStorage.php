<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageStorage
{
    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    public static function replace(?string $existingPath, ?UploadedFile $newFile, bool $remove, string $directory): ?string
    {
        if ($newFile instanceof UploadedFile) {
            self::delete($existingPath);

            return self::store($newFile, $directory);
        }

        if ($remove) {
            self::delete($existingPath);

            return null;
        }

        return $existingPath;
    }

    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
