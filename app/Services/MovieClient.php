<?php

namespace App\Services;

use App\DTO\Genre;
use App\DTO\MediaDetail;
use App\DTO\MediaPage;
use App\DTO\PersonDetail;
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

    private const DETAIL_CACHE_TTL = 60 * 60 * 6;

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
     * @return Collection<int, Genre> Genres keyed by their TMDB id.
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

    /**
     * The full detail of a single title, or null when TMDB has no such id for this media type.
     *
     * Fetches the title with its credits, videos and recommendations in one request
     * (append_to_response) so the detail page has cast, directors/creators, a trailer and what to
     * watch next without extra round-trips. Cached per media type + id. Unsuccessful responses
     * (e.g. a 404 for an unknown id) are not cached and return null, letting the caller handle a
     * missing title (the detail page redirects home).
     *
     * The key carries a version because it caches the raw payload: adding to append_to_response
     * changes that payload's shape, and without a bump every already-cached title would quietly
     * render without the new data until its TTL ran out. Bump it whenever this request changes.
     *
     * @param  int  $id  TMDB title id.
     */
    public function detail(int $id, MediaType $mediaType = MediaType::Movie): ?MediaDetail
    {
        $cacheKey = "tmdb.detail.v2.{$mediaType->value}.{$id}";

        // Cache the raw TMDB payload (plain arrays), then hydrate — see genres() for why.
        $data = Cache::get($cacheKey);

        if ($data === null) {
            $response = $this->get("{$mediaType->value}/{$id}", [
                'append_to_response' => 'credits,videos,recommendations',
            ]);

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            Cache::put($cacheKey, $data, self::DETAIL_CACHE_TTL);
        }

        return MediaDetail::fromArray($data, $mediaType);
    }

    /**
     * A single person with their full filmography, or null when TMDB has no such person id.
     *
     * combined_credits is appended so the page gets their movie and TV credits in one request
     * rather than one per media type. Cached like {@see self::detail()}; unsuccessful responses are
     * not cached, so a person TMDB adds later isn't hidden for the whole TTL.
     *
     * @param  int  $id  TMDB person id.
     */
    public function person(int $id): ?PersonDetail
    {
        $cacheKey = "tmdb.person.{$id}";

        // Cache the raw TMDB payload (plain arrays), then hydrate — see genres() for why.
        $data = Cache::get($cacheKey);

        if ($data === null) {
            $response = $this->get("person/{$id}", [
                'append_to_response' => 'combined_credits',
            ]);

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            Cache::put($cacheKey, $data, self::DETAIL_CACHE_TTL);
        }

        return PersonDetail::fromArray($data);
    }
}
