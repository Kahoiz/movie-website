<?php

namespace App\DTO;

use App\Enums\MediaType;
use App\Support\ImageHelper;
use App\Support\TitleSearch;

/**
 * A lightweight "card" representation of a movie or series, as shown in genre rows and lists.
 *
 * Movies and series share this shape so the UI can render either the same way. TMDB exposes the
 * display name as "title" for movies and "name" for series, which is normalised here.
 */
final class MediaSummary
{
    /**
     * @param  array<int, int>  $genreIds  TMDB genre ids for this title, in TMDB's own order.
     */
    public function __construct(
        public readonly int $id,
        public readonly MediaType $mediaType,
        public readonly string $title,
        /** Raw TMDB poster path (e.g. "/abc.jpg"), or null when the title has no poster. */
        public readonly ?string $posterPath,
        /**
         * The next four come from the same result rows the fields above do, and exist so search can
         * narrow a set of results *after* fetching it. TMDB's /search endpoints accept no genre,
         * rating or language parameters, so a name search combined with filters has to apply them
         * here; see {@see TitleSearch}. They double as the year and score shown on a
         * card. All default to "unknown" so the many callers that only need a poster and a title —
         * genre rows, wishlist, credits — keep working unchanged.
         */
        public readonly ?string $releaseDate = null,
        public readonly ?float $voteAverage = null,
        public readonly array $genreIds = [],
        /** ISO 639-1 code of the language the title was made in, e.g. "en", "da". */
        public readonly ?string $originalLanguage = null,
    ) {}

    /**
     * Build a summary from a single TMDB result row.
     *
     * @param  array<string, mixed>  $data  One entry from a discover/list "results" array.
     * @param  MediaType  $mediaType  TMDB omits this on type-specific endpoints, so it is passed in.
     */
    public static function fromArray(array $data, MediaType $mediaType): self
    {
        // Movies date from release_date and series from first_air_date. Combined credits mix both,
        // so this reads whichever is present rather than branching on the media type.
        $date = $data['release_date'] ?? $data['first_air_date'] ?? null;

        // TMDB sends "" for a title it has no date for, which is not a date.
        $date = is_string($date) && trim($date) !== '' ? $date : null;

        return new self(
            id: (int) ($data['id'] ?? 0),
            mediaType: $mediaType,
            title: $data['title'] ?? $data['name'] ?? '',
            posterPath: $data['poster_path'] ?? null,
            releaseDate: $date,
            // A title nobody has rated comes back as 0, which is not the same as "rated zero" —
            // it would sink to the bottom of a rating sort and be excluded by any minimum. Null
            // keeps "unrated" distinguishable from "rated badly".
            voteAverage: ($vote = (float) ($data['vote_average'] ?? 0)) > 0 ? $vote : null,
            genreIds: array_values(array_map('intval', $data['genre_ids'] ?? [])),
            originalLanguage: $data['original_language'] ?? null,
        );
    }

    /**
     * The year this title came out, or null when TMDB has no date for it.
     */
    public function year(): ?int
    {
        if ($this->releaseDate === null) {
            return null;
        }

        // A date TMDB sends as "0000-.." is not a year, so it reads as no year at all.
        return ((int) substr($this->releaseDate, 0, 4)) ?: null;
    }

    /**
     * The one line under a card in a result grid: "2010 · ★ 8.4".
     *
     * Year and score are what a visitor comparing twenty posters actually weighs, and both are
     * already on the row. Either half is dropped when TMDB has no value for it rather than shown as
     * a zero or a dash — an empty line is quieter than a placeholder, and both are equally absent.
     */
    public function metaLabel(): string
    {
        return collect([
            $this->year(),
            $this->voteAverage === null ? null : '★ '.number_format($this->voteAverage, 1),
        ])->filter()->implode(' · ');
    }

    /**
     * Absolute poster URL, or null when the title has no cover image.
     */
    public function posterUrl(string $size = 'w500'): ?string
    {
        return ImageHelper::url($this->posterPath, $size);
    }

    /**
     * Path to this title's detail page (series live under /series, movies under /movie).
     */
    public function detailUrl(): string
    {
        return "/{$this->mediaType->routeSegment()}/{$this->id}";
    }
}
