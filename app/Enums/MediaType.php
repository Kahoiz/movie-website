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
     * URL segment used in this app's own detail routes. Series live under /series rather than
     * TMDB's "tv", so the route segment differs from the backing value.
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::Movie => 'movie',
            self::Tv => 'series',
        };
    }
}
