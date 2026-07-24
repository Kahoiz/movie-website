<?php

namespace App\Support;

/**
 * Builds absolute URLs for TMDB image assets (posters, backdrops).
 *
 * TMDB returns only a relative path (e.g. "/abc.jpg"); the full URL is the configured
 * image base plus a size segment: {base}/{size}/{path} → https://image.tmdb.org/t/p/w500/abc.jpg
 */
class ImageHelper
{
    /**
     * @param  string|null  $path  Relative TMDB image path, or null when the asset is missing.
     * @param  string  $size  TMDB size token (e.g. w200, w500, original).
     * @return string|null Absolute image URL, or null when no path is available.
     */
    public static function url(?string $path, string $size = 'w500'): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $base = rtrim((string) config('services.tmdb.image_url'), '/');

        return $base.'/'.$size.'/'.ltrim($path, '/');
    }
}
