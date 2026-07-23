<?php

namespace App\Support;

use App\DTO\Genre;
use App\Enums\MediaType;
use Illuminate\Support\Collection;

/**
 * The curated set of genres shown on the frontpage, in display order.
 *
 * The brief names nine genres. All nine exist for movies; for series only some do, and two use
 * different TMDB names ("Action" → "Action & Adventure", "War" → "War & Politics"). Genres with no
 * TV equivalent (Thriller, Romance, Horror) simply resolve to nothing and are skipped for series —
 * which is exactly the brief's "series if available".
 */
class FeaturedGenres
{
    /** The nine requested genres, by their movie-genre name, in the order to display them. */
    private const FEATURED = [
        'Action', 'Comedy', 'Thriller', 'War', 'Romance', 'Drama', 'Crime', 'Documentary', 'Horror',
    ];

    /** Movie-genre name → TV-genre name, where TMDB uses a different name for the TV equivalent. */
    private const TV_ALIASES = [
        'Action' => 'Action & Adventure',
        'War' => 'War & Politics',
    ];

    /**
     * Pick the featured genres out of a full TMDB genre list, in display order.
     *
     * @param  Collection<int, Genre>  $genres  All genres for the media type (keyed by id).
     * @return Collection<int, Genre>  The featured genres that exist for this media type.
     */
    public static function resolve(Collection $genres, MediaType $mediaType): Collection
    {
        $byName = $genres->keyBy(fn (Genre $genre) => $genre->name);

        return collect(self::FEATURED)
            ->map(function (string $name) use ($mediaType, $byName): ?Genre {
                $target = $mediaType === MediaType::Tv
                    ? (self::TV_ALIASES[$name] ?? $name)
                    : $name;

                return $byName->get($target);
            })
            ->filter()
            ->values();
    }
}
