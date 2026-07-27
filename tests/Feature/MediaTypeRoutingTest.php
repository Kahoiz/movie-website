<?php

namespace Tests\Feature;

use App\Livewire\GenreShow;
use App\Livewire\Home;
use App\Livewire\MediaShow;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The site speaks one vocabulary in its URLs: "movie" and "series". TMDB's "tv" belongs to the API
 * and the database, and must never appear in an address.
 */
class MediaTypeRoutingTest extends TestCase
{
    private function fakeTmdb(): void
    {
        Http::fake([
            '*/genre/tv/list*' => Http::response([
                'genres' => [['id' => 10765, 'name' => 'Sci-Fi & Fantasy']],
            ], 200),
            '*/discover/tv*' => Http::response([
                'page' => 1,
                'total_pages' => 1,
                'total_results' => 12,
                'results' => [['id' => 1399, 'name' => 'Game of Thrones', 'poster_path' => '/got.jpg']],
            ], 200),
            '*/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'overview' => 'Seven noble families fight…',
                'first_air_date' => '2011-04-17',
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);
    }

    public function test_a_genre_listing_is_reachable_under_series(): void
    {
        $this->fakeTmdb();

        $this->get('/genre/series/10765')
            ->assertOk()
            ->assertSee('Sci-Fi &amp; Fantasy', escape: false)
            ->assertSee('Game of Thrones');
    }

    public function test_the_retired_tv_url_redirects_to_the_frontpage(): void
    {
        $this->fakeTmdb();

        $this->get('/genre/tv/10765')->assertRedirect(url('/'));
    }

    public function test_an_unknown_media_type_redirects_to_the_frontpage(): void
    {
        $this->get('/genre/podcast/28')->assertRedirect(url('/'));
    }

    public function test_a_detail_page_is_reachable_under_series(): void
    {
        $this->fakeTmdb();

        $this->get('/series/1399')->assertOk()->assertSee('Game of Thrones');
    }

    public function test_the_detail_component_redirects_for_an_unknown_media_type(): void
    {
        Livewire::test(MediaShow::class, ['type' => 'nonsense', 'id' => 550])
            ->assertRedirect(url('/'));
    }

    public function test_the_genre_component_redirects_for_an_unknown_media_type(): void
    {
        Livewire::test(GenreShow::class, ['type' => 'nonsense', 'id' => 28])
            ->assertRedirect(url('/'));
    }

    public function test_the_detail_component_rejects_tmdbs_own_word(): void
    {
        // Guards against the API vocabulary leaking back into component input.
        Livewire::test(MediaShow::class, ['type' => 'tv', 'id' => 1399])
            ->assertRedirect(url('/'));
    }

    public function test_the_frontpage_links_to_genre_listings_using_the_url_vocabulary(): void
    {
        Http::fake([
            '*/genre/movie/list*' => Http::response(['genres' => [['id' => 28, 'name' => 'Action']]], 200),
            '*/genre/tv/list*' => Http::response(['genres' => [['id' => 10759, 'name' => 'Action & Adventure']]], 200),
            '*/discover/movie*' => Http::response([
                'page' => 1, 'total_pages' => 1, 'total_results' => 1,
                'results' => [['id' => 550, 'title' => 'Fight Club', 'poster_path' => '/a.jpg']],
            ], 200),
            '*/discover/tv*' => Http::response([
                'page' => 1, 'total_pages' => 1, 'total_results' => 1,
                'results' => [['id' => 1399, 'name' => 'Game of Thrones', 'poster_path' => '/got.jpg']],
            ], 200),
        ]);

        // The toggle carries the enum's own value ("tv"); the link it renders must not.
        Livewire::test(Home::class)
            ->call('setMediaType', 'tv')
            ->assertSee('/genre/series/10759', escape: false)
            ->assertDontSee('/genre/tv/', escape: false);
    }
}
