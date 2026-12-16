<?php

use App\Support\MediaStorage;

if (! function_exists('media_disk')) {
    function media_disk(): string
    {
        return MediaStorage::diskName();
    }
}

if (! function_exists('media_url')) {
    function media_url(?string $path, string $fallback = 'images/hero/hero_dokun.png'): string
    {
        return MediaStorage::url($path, $fallback);
    }
}

if (! function_exists('media_delete')) {
    function media_delete(?string $path): void
    {
        MediaStorage::delete($path);
    }
}
