<?php

namespace App\Services;

use App\DTO\Genre;
use App\DTO\MediaDetail;
use App\DTO\MediaPage;
use App\DTO\PersonDetail;
use App\DTO\PersonSummary;
use App\Enums\MediaType;
use App\Support\SearchQuery;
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

    /**
     * People lookups are cached for an hour rather than six.
     *
     * A discover page for a genre is the same all day, but a person lookup is a reaction to
     * something the visitor is typing right now, and TMDB's people index changes continuously. An
     * hour is long enough that correcting a typo and typing the name again costs nothing.
     */
    private const SEARCH_CACHE_TTL = 60 * 60;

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
     * A page of titles matching an arbitrary set of discover filters.
     *
     * The open counterpart to {@see self::discoverByGenre()}: that one answers the single question
     * the frontpage and genre pages ask, this one takes whatever combination the search surface has
     * assembled — genres, cast, release window, rating floor, runtime, language, sort order. Params
     * are passed through under TMDB's own names, because the caller that builds them
     * ({@see SearchQuery}) is the thing that knows which of them are valid for which
     * media type; inventing a second vocabulary here would only have to be translated back.
     *
     * @param  array<string, scalar>  $params  TMDB discover parameters, without `page`.
     * @param  int  $page  1-based page number.
     */
    public function discover(MediaType $mediaType, array $params = [], int $page = 1): MediaPage
    {
        // Sorted so two equivalent filter sets built in a different order share one cache entry.
        ksort($params);

        // Cache the raw TMDB response (plain arrays), then hydrate — see genres() for why.
        $response = Cache::remember(
            "tmdb.discover.q.{$mediaType->value}.".md5(json_encode($params).":{$page}"),
            self::DISCOVER_CACHE_TTL,
            fn () => $this->get("discover/{$mediaType->value}", [...$params, 'page' => $page])->json() ?? [],
        );

        return MediaPage::fromArray($response, $mediaType);
    }

    /**
     * People whose name matches a free-text query, most recognisable first.
     *
     * Backs the actor suggestions in the search bar, and is the only text query this site makes of
     * TMDB. It exists because TMDB has no "filter by actor name" — cast filtering is by person id —
     * so every actor filter has to start by turning a typed name into one.
     *
     * @param  string  $query  What the visitor typed.
     * @param  int  $limit  How many suggestions to keep.
     * @return Collection<int, PersonSummary>
     */
    public function searchPeople(string $query, int $limit = 8): Collection
    {
        $query = trim($query);

        if ($query === '') {
            return collect();
        }

        // Cache the raw TMDB payload (plain arrays), then hydrate — see genres() for why.
        $results = Cache::remember(
            'tmdb.search.person.'.md5(mb_strtolower($query)),
            self::SEARCH_CACHE_TTL,
            fn () => $this->get('search/person', [
                'query' => $query,
                'include_adult' => 'false',
            ])->json('results', []),
        );

        return collect($results)
            // TMDB orders by its own popularity, which is what "did you mean" wants, but it also
            // returns people with no credits at all. One recognisable title is the bar for being
            // offered as a filter: a name a visitor cannot place is not a useful chip.
            ->filter(fn (array $person) => ($person['known_for'] ?? []) !== [])
            ->take($limit)
            ->map(fn (array $person) => PersonSummary::fromArray($person))
            ->values();
    }

    /**
     * One person reduced to name, face and known-for, or null when TMDB has no such id.
     *
     * Chips restored from the URL arrive as bare ids, and this puts names back on them. It goes
     * through {@see self::person()} rather than the search endpoint so it shares that cache entry:
     * anyone who has opened this person's page already paid for the payload, and anyone who lands
     * here first warms it for them.
     */
    public function personSummary(int $id): ?PersonSummary
    {
        $person = $this->person($id);

        return $person === null ? null : PersonSummary::fromDetail($person);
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
