<?php

namespace Tests\Feature;

use App\Livewire\Home;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    /** The nine movie genres the frontpage features. */
    private function fakeTmdb(): void
    {
        Http::fake([
            '*/genre/movie/list*' => Http::response([
                'genres' => [
                    ['id' => 28, 'name' => 'Action'],
                    ['id' => 35, 'name' => 'Comedy'],
                    ['id' => 53, 'name' => 'Thriller'],
                    ['id' => 10752, 'name' => 'War'],
                    ['id' => 10749, 'name' => 'Romance'],
                    ['id' => 18, 'name' => 'Drama'],
                    ['id' => 80, 'name' => 'Crime'],
                    ['id' => 99, 'name' => 'Documentary'],
                    ['id' => 27, 'name' => 'Horror'],
                ],
            ], 200),
            '*/genre/tv/list*' => Http::response([
                'genres' => [
                    ['id' => 10759, 'name' => 'Action & Adventure'],
                    ['id' => 35, 'name' => 'Comedy'],
                ],
            ], 200),
            '*/discover/movie*' => Http::response([
                'page' => 1,
                'total_pages' => 60,
                'total_results' => 1234,
                'results' => [
                    ['id' => 550, 'title' => 'Fight Club', 'poster_path' => '/a.jpg'],
                ],
            ], 200),
            '*/discover/tv*' => Http::response([
                'page' => 1,
                'total_pages' => 10,
                'total_results' => 500,
                'results' => [
                    ['id' => 1399, 'name' => 'Game of Thrones', 'poster_path' => '/got.jpg'],
                ],
            ], 200),
        ]);
    }

    public function test_it_shows_featured_movie_genres_with_counts_and_titles(): void
    {
        $this->fakeTmdb();

        $this->get('/')
            ->assertOk()
            ->assertSee('Action')
            ->assertSee('Horror')
            ->assertSee('1,234 titles')   // formatted total_results
            ->assertSee('Fight Club');
    }

    public function test_the_frontpage_leads_with_a_compact_toolbar_rather_than_a_hero(): void
    {
        $this->fakeTmdb();

        $this->get('/')
            ->assertOk()
            // A real heading survives the hero being removed — it is the page's only h1.
            ->assertSee('Browse by genre')
            ->assertSee('<h1', escape: false)
            // The toggle is the one part of the old hero worth keeping.
            ->assertSee('setMediaType', escape: false)
            // …and the marketing copy that made it bulky is gone.
            ->assertDontSee('Explore hand-picked genres')
            ->assertDontSee("you're in the mood for", escape: false);
    }

    public function test_toggling_to_series_shows_only_available_tv_genres(): void
    {
        $this->fakeTmdb();

        Livewire::test(Home::class)
            ->assertSee('Action')          // movie default
            ->call('setMediaType', 'tv')
            ->assertSet('mediaType', 'tv')
            ->assertSee('Action & Adventure')  // TV-aliased genre name
            ->assertSee('Game of Thrones')
            ->assertDontSee('Horror');     // no TV equivalent → not shown
    }
}
