<?php

namespace App\Enums;

/**
 * The kinds of title this site handles. Backed values match TMDB's own media_type strings
 * ("movie" / "tv"), so the enum can be used directly when building TMDB endpoints.
 */
enum MediaType: string
{
    case Movie = 'movie';
    case Tv = 'tv';

    /**
     * Series are accessed with /series rather than
     * TMDB's "tv", so the route segment differs from the backing value.
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::Movie => 'movie',
            self::Tv => 'series',
        };
    }

    /**
     * The inverse of {@see self::routeSegment()}: turn a URL segment back into a media type.
     *
     * This is the only way a media type should be read out of a URL. Note "tv" is rejected — it is
     * what TMDB and the database call it, never what this site's addresses call it.
     */
    public static function fromRouteSegment(?string $segment): ?self
    {
        return match ($segment) {
            'movie' => self::Movie,
            'series' => self::Tv,
            default => null,
        };
    }
}
