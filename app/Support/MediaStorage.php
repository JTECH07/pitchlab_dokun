<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Centralise le stockage des médias téléversés.
 *
 * Le disque est configurable via MEDIA_DISK (public par défaut, ou s3 pour
 * Amazon S3 / Cloudflare R2 / Backblaze B2). Les fichiers livrés avec
 * l'application (images/, ...) restent servis depuis public/.
 */
class MediaStorage
{
    public static function diskName(): string
    {
        return (string) config('dokun.media_disk', 'public');
    }

    public static function disk()
    {
        return Storage::disk(self::diskName());
    }

    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::diskName());
    }

    public static function url(?string $path, string $fallback = 'images/hero/hero_dokun.png'): string
    {
        if (! $path) {
            return asset($fallback);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Fichiers livrés avec le dépôt (public/images, ...) et anciens médias
        // stockés directement dans public/media.
        if (file_exists(public_path($path))) {
            return asset($path);
        }

        return self::disk()->url($path);
    }

    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        // Anciens fichiers dans public/ (images livrées, public/media, ...).
        if (file_exists(public_path($path))) {
            @unlink(public_path($path));
        }

        try {
            self::disk()->delete($path);
        } catch (\Throwable $e) {
            // Le fichier peut déjà être absent du disque distant : on ignore.
        }
    }
}
