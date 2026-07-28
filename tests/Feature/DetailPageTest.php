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

    public function test_an_unknown_id_explains_itself_instead_of_redirecting_silently(): void
    {
        Http::fake(['*/movie/99999999*' => Http::response([], 404)]);

        $this->get('/movie/99999999')
            ->assertRedirect('/')
            ->assertSessionHas('toast', "We couldn't find that title.");
    }

    public function test_the_toast_is_shown_on_the_page_it_lands_on(): void
    {
        $this->withSession(['toast' => "We couldn't find that title."])
            ->get('/')
            ->assertOk()
            ->assertSee("We couldn't find that title.");
    }

    public function test_the_trailer_modal_is_a_real_dialog(): void
    {
        // Without these a keyboard or screen-reader user can tab straight out of an open modal into
        // the page behind it, and the background scrolls under the video.
        $this->fakeMovie();

        $this->get('/movie/550')
            ->assertOk()
            ->assertSee('role="dialog"', escape: false)
            ->assertSee('aria-modal="true"', escape: false)
            ->assertSee('x-trap.noscroll', escape: false);
    }

    public function test_a_released_movie_does_not_announce_that_it_is_released(): void
    {
        // "Released" on a film from 1999 says nothing the year beside the title doesn't.
        $this->fakeMovie();

        $this->get('/movie/550')
            ->assertOk()
            ->assertDontSee('Released');
    }

    public function test_a_movie_shows_how_long_it_is(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'runtime' => 139,
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $this->get('/movie/550')->assertOk()->assertSee('2h 19m');
    }

    public function test_a_series_shows_how_many_seasons_and_episodes_it_has(): void
    {
        Http::fake([
            '*/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'number_of_seasons' => 8,
                'number_of_episodes' => 73,
                'genres' => [],
                'created_by' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $this->get('/series/1399')
            ->assertOk()
            ->assertSee('8 seasons')
            ->assertSee('73 episodes');
    }

    public function test_the_cast_is_listed_before_the_crew(): void
    {
        $this->fakeMovie();

        $body = $this->get('/movie/550')->assertOk()->getContent();

        $this->assertNotFalse($body);
        $this->assertLessThan(strpos($body, '>Crew<'), strpos($body, '>Cast<'));
    }

    public function test_it_suggests_what_to_watch_next(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
                'recommendations' => ['results' => [
                    ['id' => 807, 'title' => 'Se7en', 'poster_path' => '/se.jpg'],
                ]],
            ], 200),
        ]);

        $this->get('/movie/550')
            ->assertOk()
            ->assertSee('More like this')
            ->assertSee('Se7en')
            ->assertSee('/movie/807', escape: false);
    }

    public function test_the_suggestions_section_is_omitted_when_tmdb_has_none(): void
    {
        $this->fakeMovie();

        $this->get('/movie/550')->assertOk()->assertDontSee('More like this');
    }

    public function test_it_404s_for_a_non_numeric_id(): void
    {
        $this->get('/movie/not-a-number')->assertNotFound();
    }
}
