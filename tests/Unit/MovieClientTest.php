<?php

namespace Tests\Unit;

use App\DTO\Genre;
use App\Enums\MediaType;
use App\Services\MovieClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieClientTest extends TestCase
{
    public function test_it_initializes_with_default_config(): void
    {
        config([
            'services.tmdb.url' => 'https://api.themoviedb.org/3',
            'services.tmdb.api_key' => 'test-api-key',
            'services.tmdb.token' => '',
        ]);

        $client = new MovieClient;

        $this->assertEquals('https://api.themoviedb.org/3', $client->baseUrl);
        $this->assertEquals('test-api-key', $client->apiKey);
        $this->assertEquals('', $client->token);
    }

    public function test_it_sends_requests_with_bearer_token(): void
    {
        Http::fake([
            'api.themoviedb.org/3/*' => Http::response(['status' => 'success'], 200),
        ]);

        $client = new MovieClient(
            baseUrl: 'https://api.themoviedb.org/3',
            token: 'my-bearer-token'
        );

        $response = $client->get('movie/550');

        $this->assertTrue($response->successful());
        $this->assertEquals(['status' => 'success'], $response->json());

        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer my-bearer-token') &&
                   $request->url() === 'https://api.themoviedb.org/3/movie/550';
        });
    }

    public function test_it_sends_requests_with_api_key_query_param_when_token_is_absent(): void
    {
        config(['services.tmdb.token' => '']);

        Http::fake([
            'api.themoviedb.org/3/*' => Http::response(['status' => 'success'], 200),
        ]);

        $client = new MovieClient(
            baseUrl: 'https://api.themoviedb.org/3',
            apiKey: 'my-api-key',
            token: ''
        );

        $response = $client->get('movie/popular');

        $this->assertTrue($response->successful());

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.themoviedb.org/3/movie/popular?api_key=my-api-key';
        });
    }

    public function test_it_can_be_resolved_from_container(): void
    {
        config([
            'services.tmdb.url' => 'https://api.themoviedb.org/3',
            'services.tmdb.api_key' => 'config-api-key',
            'services.tmdb.token' => '',
        ]);

        $client = app(MovieClient::class);

        $this->assertInstanceOf(MovieClient::class, $client);
        $this->assertEquals('config-api-key', $client->apiKey);
    }

    public function test_it_can_call_authentication_endpoint(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/authentication*' => Http::response([
                'success' => true,
                'status_code' => 1,
                'status_message' => 'Success.',
            ], 200),
        ]);

        $client = new MovieClient(
            baseUrl: 'https://api.themoviedb.org/3',
            apiKey: 'test-key'
        );

        $response = $client->testAuthentication();

        $this->assertTrue($response->successful());
        $this->assertEquals(1, $response->json('status_code'));

        Http::assertSent(function (Request $request) {
            return str_starts_with($request->url(), 'https://api.themoviedb.org/3/authentication');
        });
    }

    public function test_it_fetches_and_maps_movie_genres_keyed_by_id(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/genre/movie/list*' => Http::response([
                'genres' => [
                    ['id' => 28, 'name' => 'Action'],
                    ['id' => 35, 'name' => 'Comedy'],
                ],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $genres = $client->genres(MediaType::Movie);

        $this->assertCount(2, $genres);
        $this->assertInstanceOf(Genre::class, $genres->get(28));
        $this->assertSame('Action', $genres->get(28)->name);
        $this->assertSame(MediaType::Movie, $genres->get(28)->mediaType);
        $this->assertSame('Comedy', $genres->get(35)->name);
    }

    public function test_it_requests_the_tv_genre_endpoint_for_series(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/genre/tv/list*' => Http::response([
                'genres' => [
                    ['id' => 10759, 'name' => 'Action & Adventure'],
                ],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $genres = $client->genres(MediaType::Tv);

        $this->assertSame('Action & Adventure', $genres->get(10759)->name);
        $this->assertSame(MediaType::Tv, $genres->get(10759)->mediaType);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/genre/tv/list'));
    }

    public function test_it_caches_the_genre_list_and_hits_the_api_only_once(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/genre/movie/list*' => Http::response([
                'genres' => [['id' => 28, 'name' => 'Action']],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $client->genres(MediaType::Movie);
        $client->genres(MediaType::Movie);

        Http::assertSentCount(1);
    }

    public function test_cached_genres_survive_a_serializing_cache_store(): void
    {
        // The default test cache store ('array') never serializes, which hides serialization bugs.
        // The 'file' store serializes like the production database store, so a cache hit here goes
        // through a real serialize/unserialize round-trip.
        config(['cache.default' => 'file']);
        Cache::store('file')->flush();

        Http::fake([
            'https://api.themoviedb.org/3/genre/movie/list*' => Http::response([
                'genres' => [['id' => 28, 'name' => 'Action']],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $client->genres(MediaType::Movie);          // populates the cache
        $fromCache = $client->genres(MediaType::Movie); // reads it back through unserialize

        $this->assertInstanceOf(Genre::class, $fromCache->get(28));
        $this->assertSame('Action', $fromCache->get(28)->name);

        Cache::store('file')->flush();
    }

    public function test_it_discovers_a_genres_titles_with_count_and_paging(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/discover/movie*' => Http::response([
                'page' => 1,
                'total_pages' => 60,
                'total_results' => 1187,
                'results' => [
                    ['id' => 550, 'title' => 'Fight Club', 'poster_path' => '/a.jpg'],
                    ['id' => 807, 'title' => 'Se7en', 'poster_path' => '/b.jpg'],
                ],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $page = $client->discoverByGenre(28, MediaType::Movie);

        $this->assertSame(1187, $page->totalResults);
        $this->assertCount(2, $page->items);
        $this->assertSame('Fight Club', $page->items->first()->title);

        // The genre id is passed through as with_genres and the movie discover endpoint is used.
        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/discover/movie')
                && $request['with_genres'] == 28
                && $request['page'] == 1;
        });
    }

    public function test_it_discovers_series_from_the_tv_endpoint_with_a_page(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/discover/tv*' => Http::response([
                'page' => 3,
                'total_pages' => 10,
                'total_results' => 200,
                'results' => [
                    ['id' => 1399, 'name' => 'Game of Thrones', 'poster_path' => '/got.jpg'],
                ],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $page = $client->discoverByGenre(10759, MediaType::Tv, 3);

        $this->assertSame(3, $page->page);
        $this->assertSame(MediaType::Tv, $page->items->first()->mediaType);
        $this->assertSame('Game of Thrones', $page->items->first()->title);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/discover/tv')
                && $request['page'] == 3;
        });
    }

    public function test_it_caches_discover_results_per_genre_and_page(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/discover/movie*' => Http::response([
                'page' => 1, 'total_pages' => 1, 'total_results' => 1,
                'results' => [['id' => 1, 'title' => 'Once', 'poster_path' => '/x.jpg']],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $client->discoverByGenre(28, MediaType::Movie, 1);
        $client->discoverByGenre(28, MediaType::Movie, 1);

        Http::assertSentCount(1);
    }

    public function test_it_fetches_a_movie_detail_with_credits_videos_and_recommendations_appended(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'release_date' => '1999-10-15',
                'genres' => [['id' => 18, 'name' => 'Drama']],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $detail = $client->detail(550, MediaType::Movie);

        $this->assertNotNull($detail);
        $this->assertSame('Fight Club', $detail->title);
        $this->assertSame(1999, $detail->year);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/movie/550')
                && $request['append_to_response'] === 'credits,videos,recommendations';
        });
    }

    public function test_it_fetches_a_series_detail_from_the_tv_endpoint(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'first_air_date' => '2011-04-17',
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $detail = $client->detail(1399, MediaType::Tv);

        $this->assertSame('Game of Thrones', $detail->title);
        $this->assertSame(MediaType::Tv, $detail->mediaType);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/tv/1399'));
    }

    public function test_it_returns_null_and_does_not_cache_an_unknown_id(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/movie/999999*' => Http::response(['status_code' => 34], 404),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $this->assertNull($client->detail(999999, MediaType::Movie));

        // A failed lookup is not cached, so a second call hits TMDB again.
        $client->detail(999999, MediaType::Movie);
        Http::assertSentCount(2);
    }

    public function test_it_caches_a_successful_detail_lookup(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $client->detail(550, MediaType::Movie);
        $client->detail(550, MediaType::Movie);

        Http::assertSentCount(1);
    }

    public function test_it_fetches_a_person_with_combined_credits_appended(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/person/287*' => Http::response([
                'id' => 287,
                'name' => 'Brad Pitt',
                'combined_credits' => ['cast' => [], 'crew' => []],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $person = $client->person(287);

        $this->assertNotNull($person);
        $this->assertSame('Brad Pitt', $person->name);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/person/287')
                && $request['append_to_response'] === 'combined_credits';
        });
    }

    public function test_it_returns_null_for_an_unknown_person(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/person/999999*' => Http::response(['status_code' => 34], 404),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $this->assertNull($client->person(999999));
    }

    public function test_it_does_not_cache_a_missing_person(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/person/999999*' => Http::response(['status_code' => 34], 404),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        // A 404 must stay uncached, so a person TMDB adds later isn't hidden for the whole TTL.
        $client->person(999999);
        $client->person(999999);

        Http::assertSentCount(2);
    }

    public function test_it_caches_a_successful_person_lookup(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/person/287*' => Http::response([
                'id' => 287,
                'name' => 'Brad Pitt',
                'combined_credits' => ['cast' => [], 'crew' => []],
            ], 200),
        ]);

        $client = new MovieClient(baseUrl: 'https://api.themoviedb.org/3', apiKey: 'test-key');

        $client->person(287);
        $client->person(287);

        Http::assertSentCount(1);
    }
}
