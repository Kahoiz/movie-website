<?php

namespace App\Services;

use App\DTO\Genre;
use App\DTO\MediaPage;
use App\Enums\MediaType;
use App\Traits\MakesRequests;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MovieClient
{
    use MakesRequests;

    private const GENRE_CACHE_TTL = 60 * 60 * 24;

    private const DISCOVER_CACHE_TTL = 60 * 60 * 6;

    public readonly string $baseUrl;

    public readonly string $apiKey;

    public readonly string $token;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?string $token = null,
    ) {
        $this->baseUrl = $baseUrl ?? config('services.tmdb.url');
        $this->apiKey = $apiKey ?? config('services.tmdb.api_key');
        $this->token = $token ?? config('services.tmdb.token');
    }

    /**
     * Test connection against the TMDB authentication endpoint on /test.
     */
    public function testAuthentication(): Response
    {
        return $this->get('authentication');
    }

    /**
     * All genres TMDB defines for the given media type, keyed by genre id.
     *
     * The genre list changes very rarely, so it is cached per media type. Movies and series have
     * separate lists with different ids, hence the media type is part of the endpoint and cache key.
     *
     * @return Collection<int, Genre>  Genres keyed by their TMDB id.
     */
    public function genres(MediaType $mediaType = MediaType::Movie): Collection
    {
        // Cache the raw TMDB payload (plain arrays), then hydrate. Caching hydrated DTOs/enums
        // would serialize objects into the cache store and fail to unserialize cleanly.
        $genres = Cache::remember(
            "tmdb.genres.{$mediaType->value}",
            self::GENRE_CACHE_TTL,
            fn () => $this->get("genre/{$mediaType->value}/list")->json('genres', []),
        );

        return collect($genres)
            ->map(fn (array $genre) => Genre::fromArray($genre, $mediaType))
            ->keyBy(fn (Genre $genre) => $genre->id);
    }

    /**
     * A page of titles belonging to a genre, plus the genre's total count and paging metadata.
     *
     * Backs both the frontpage genre row (show the first few items) and the full genre page
     * (render every item with pagination). Cached per media type + genre + page.
     *
     * @param  int  $genreId  TMDB genre id (see {@see self::genres()}).
     * @param  int  $page  1-based page number.
     */
    public function discoverByGenre(int $genreId, MediaType $mediaType = MediaType::Movie, int $page = 1): MediaPage
    {
        // Cache the raw TMDB response (plain arrays), then hydrate — see genres() for why.
        $response = Cache::remember(
            "tmdb.discover.{$mediaType->value}.{$genreId}.{$page}",
            self::DISCOVER_CACHE_TTL,
            fn () => $this->get("discover/{$mediaType->value}", [
                'with_genres' => $genreId,
                'page' => $page,
            ])->json() ?? [],
        );

        return MediaPage::fromArray($response, $mediaType);
    }
}
