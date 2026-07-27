<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DetailPageTest extends TestCase
{
    private function fakeMovie(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'overview' => 'A ticking-time-bomb insomniac and a soap salesman…',
                'release_date' => '1999-10-15',
                'poster_path' => '/poster.jpg',
                'backdrop_path' => '/backdrop.jpg',
                'vote_average' => 8.433,
                'genres' => [['id' => 18, 'name' => 'Drama']],
                'credits' => [
                    'cast' => [
                        ['name' => 'Brad Pitt', 'character' => 'Tyler Durden', 'profile_path' => '/bp.jpg'],
                    ],
                    'crew' => [['name' => 'David Fincher', 'job' => 'Director']],
                ],
                'videos' => [
                    'results' => [['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'trailer1']],
                ],
            ], 200),
        ]);
    }

    public function test_it_shows_the_movie_detail(): void
    {
        $this->fakeMovie();

        $this->get('/movie/550')
            ->assertOk()
            ->assertSee('Fight Club')
            ->assertSee('1999')
            ->assertSee('Drama')
            ->assertSee('Crew')
            ->assertSee('David Fincher')
            ->assertSee('Cast')
            ->assertSee('Brad Pitt')
            ->assertSee('Tyler Durden')
            ->assertSee('8.4')                                  // user score next to the media type
            ->assertSee('youtube-nocookie.com/embed/trailer1'); // trailer embedded in the modal
    }

    public function test_it_shows_a_series_detail_under_the_series_path(): void
    {
        Http::fake([
            '*/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'overview' => 'Seven noble families fight…',
                'first_air_date' => '2011-04-17',
                'genres' => [['id' => 10765, 'name' => 'Sci-Fi & Fantasy']],
                'created_by' => [['name' => 'David Benioff']],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $this->get('/series/1399')
            ->assertOk()
            ->assertSee('Game of Thrones')
            ->assertSee('2011')
            ->assertSee('Creator')
            ->assertSee('David Benioff');
    }

    public function test_it_redirects_to_the_frontpage_for_an_unknown_id(): void
    {
        Http::fake([
            '*/movie/999999*' => Http::response(['status_code' => 34], 404),
        ]);

        $this->get('/movie/999999')->assertRedirect(url('/'));
    }

    public function test_it_shows_the_original_language_and_release_status(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'original_language' => 'ja',
                'status' => 'Post Production',
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $this->get('/movie/550')
            ->assertOk()
            ->assertSee('Original language')
            ->assertSee('Japanese')
            ->assertSee('Coming soon');
    }

    public function test_a_series_shows_whether_it_is_still_running(): void
    {
        Http::fake([
            '*/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'original_language' => 'en',
                'status' => 'Returning Series',
                'genres' => [],
                'created_by' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $this->get('/series/1399')
            ->assertOk()
            ->assertSee('Returning series')
            ->assertSee('English');
    }

    public function test_it_404s_for_a_non_numeric_id(): void
    {
        $this->get('/movie/not-a-number')->assertNotFound();
    }
}
