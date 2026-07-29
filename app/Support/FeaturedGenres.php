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
     * Re-point a set of genre ids at the equivalent genres in another media type's list.
     *
     * Movies and series have separate genre lists with different ids for the same idea — "Drama" is
     * 18 for movies and 18 for series by coincidence, but "Action" is 28 for movies and does not
     * exist for series at all, where the nearest thing is "Action & Adventure" (10759). So a
     * visitor who has picked genres and then switches from Movies to Series would otherwise be
     * filtering by ids that mean nothing on the other side, and get an empty page.
     *
     * Matching is by name, through the same aliases the frontpage uses. Genres with no counterpart
     * are dropped: there is no honest series equivalent of Horror, and inventing one would be worse
     * than losing the chip.
     *
     * @param  array<int, int>  $ids  Genre ids valid in the $from list.
     * @param  Collection<int, Genre>  $from  The full genre list they came from (keyed by id).
     * @param  Collection<int, Genre>  $to  The full genre list to translate into (keyed by id).
     * @return array<int, int> Equivalent ids in the $to list, in their original order.
     */
    public static function translate(array $ids, Collection $from, Collection $to): array
    {
        $toByName = $to->keyBy(fn (Genre $genre) => $genre->name);
        $aliases = self::TV_ALIASES + array_flip(self::TV_ALIASES);

        return collect($ids)
            ->map(function (int $id) use ($from, $toByName, $aliases): ?int {
                $name = $from->get($id)?->name;

                if ($name === null) {
                    return null;
                }

                // The name as-is first: most genres are spelled identically in both lists, and only
                // the handful in TV_ALIASES need translating.
                return ($toByName->get($name) ?? $toByName->get($aliases[$name] ?? ''))?->id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pick the featured genres out of a full TMDB genre list, in display order.
     *
     * @param  Collection<int, Genre>  $genres  All genres for the media type (keyed by id).
     * @return Collection<int, Genre> The featured genres that exist for this media type.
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
