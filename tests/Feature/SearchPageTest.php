<?php

namespace Tests\Feature;

use App\Livewire\Search;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SearchPageTest extends TestCase
{
    /**
     * Stand TMDB up with a small, predictable catalogue.
     *
     * Called per test rather than from setUp so overrides can be passed in: Http::fake() appends to
     * the stubs already registered and the first matching pattern wins, so an override has to be
     * registered ahead of the default it replaces — which is what the array union here does.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function fakeTmdb(array $overrides = []): void
    {
        Http::fake($overrides + [
            // Ordered so the more specific search endpoints win before the bare /person/{id} one.
            '*/genre/movie/list*' => Http::response(['genres' => [
                ['id' => 28, 'name' => 'Action'],
                ['id' => 35, 'name' => 'Comedy'],
                ['id' => 878, 'name' => 'Science Fiction'],
            ]]),
            '*/genre/tv/list*' => Http::response(['genres' => [
                ['id' => 10759, 'name' => 'Action & Adventure'],
                ['id' => 35, 'name' => 'Comedy'],
            ]]),
            '*/search/person*' => Http::response(['results' => [[
                'id' => 2037,
                'name' => 'Cillian Murphy',
                'profile_path' => '/c.jpg',
                'known_for_department' => 'Acting',
                'known_for' => [['title' => 'Oppenheimer'], ['title' => 'Peaky Blinders']],
            ]]]),
            '*/discover/movie*' => Http::response([
                'page' => 1, 'total_pages' => 2, 'total_results' => 37,
                'results' => [[
                    'id' => 155, 'title' => 'The Dark Knight', 'poster_path' => '/d.jpg',
                    'genre_ids' => [28], 'release_date' => '2008-07-16', 'vote_average' => 8.5,
                ]],
            ]),
            '*/discover/tv*' => Http::response([
                'page' => 1, 'total_pages' => 1, 'total_results' => 4,
                'results' => [[
                    'id' => 1396, 'name' => 'Breaking Bad', 'poster_path' => '/b.jpg',
                    'genre_ids' => [10759], 'first_air_date' => '2008-01-20', 'vote_average' => 8.9,
                ]],
            ]),
            '*/person/2037*' => Http::response([
                'id' => 2037,
                'name' => 'Cillian Murphy',
                'profile_path' => '/c.jpg',
                'known_for_department' => 'Acting',
                'combined_credits' => ['cast' => [], 'crew' => []],
            ]),
        ]);
    }

    public function test_the_page_opens_with_its_controls_and_results_already_there(): void
    {
        $this->fakeTmdb();

        $this->get('/search')
            ->assertOk()
            // Filters are to hand immediately, not behind an empty state.
            ->assertSee('Release year')
            ->assertSee('Minimum rating')
            ->assertSee('Original language')
            // And the grid already has something in it.
            ->assertSee('Popular right now')
            ->assertSee('The Dark Knight')
            // No filter count until a filter exists.
            ->assertDontSee('match your');
    }

    public function test_the_header_offers_a_link_into_search_not_a_text_box(): void
    {
        $this->fakeTmdb();

        $this->get('/')
            ->assertOk()
            ->assertSee(url('/search'))
            // There is no free-text title search, so the header must not imply one.
            ->assertDontSee('name="q"', escape: false);
    }

    public function test_typing_a_name_offers_matching_people(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->set('draft', 'cillian')
            ->assertSee('Cillian Murphy')
            // The known-for line is what tells two people with the same name apart.
            ->assertSee('Oppenheimer · Peaky Blinders')
            ->assertSee('Actors &amp; crew', escape: false);
    }

    public function test_typing_a_genre_name_offers_that_genre(): void
    {
        $this->fakeTmdb();

        // Genres are matched locally against this media type's list, not sent to TMDB.
        Livewire::test(Search::class)
            ->set('draft', 'com')
            ->assertSee('Genres')
            ->assertSee('Comedy');
    }

    public function test_picking_an_actor_turns_them_into_a_chip_and_clears_the_bar(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->set('draft', 'cillian')
            ->call('addPerson', 2037)
            ->assertSet('castIds', [2037])
            ->assertSet('draft', '')
            ->assertSee('Cillian Murphy');
    }

    public function test_genres_toggle_on_and_off(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->call('toggleGenre', 28)
            ->assertSet('genreIds', [28])
            ->assertSee('The Dark Knight')
            ->assertSee('37')
            ->assertSee('movies match your 1 filter')
            ->call('toggleGenre', 28)
            ->assertSet('genreIds', []);
    }

    public function test_switching_media_type_re_points_the_chosen_genres(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->call('toggleGenre', 28)
            ->call('setType', 'series')
            ->assertSet('type', 'series')
            // Action (28) has no series equivalent by that name; TMDB calls it Action & Adventure.
            ->assertSet('genreIds', [10759])
            ->assertSee('Breaking Bad');
    }

    public function test_a_genre_with_no_series_equivalent_is_dropped_rather_than_kept_as_a_dead_id(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->call('toggleGenre', 878) // Science Fiction: not in the faked TV list
            ->call('setType', 'series')
            ->assertSet('genreIds', []);
    }

    public function test_narrowing_a_search_returns_to_the_first_page(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->call('toggleGenre', 28)
            ->call('nextPage')
            ->assertSet('page', 2)
            ->call('toggleGenre', 35)
            ->assertSet('page', 1);
    }

    public function test_an_empty_result_set_offers_a_way_out_of_it(): void
    {
        $this->fakeTmdb(['*/discover/movie*' => Http::response([
            'page' => 1, 'total_pages' => 0, 'total_results' => 0, 'results' => [],
        ])]);

        Livewire::test(Search::class)
            ->call('toggleGenre', 28)
            ->set('minRating', 9)
            ->assertSee('Nothing matches all 2 filters')
            ->assertSee('Drop the ★ 9.0+ rating')
            ->assertSee('Start over');
    }

    public function test_clearing_everything_returns_to_the_resting_state(): void
    {
        $this->fakeTmdb();

        Livewire::test(Search::class)
            ->call('toggleGenre', 28)
            ->call('addPerson', 2037)
            ->call('resetAll')
            ->assertSet('castIds', [])
            ->assertSet('genreIds', [])
            ->assertSee('Popular right now');
    }

    public function test_the_whole_search_survives_a_round_trip_through_the_url(): void
    {
        $this->fakeTmdb();

        $this->get('/search?type=series&genre[]=35&with[]=2037&from=2015&to=2020&rating=7.5&sort=newest')
            ->assertOk()
            ->assertSee('Comedy')
            ->assertSee('Cillian Murphy')
            ->assertSee('2015–2020')
            ->assertSee('★ 7.5+');
    }

    public function test_a_hand_edited_url_cannot_put_the_page_into_a_broken_state(): void
    {
        $this->fakeTmdb();

        $this->get('/search?type=podcast&genre[]=abc&from=1200&to=9999&rating=99&length=epic&lang=klingon&sort=cheapest&page=-4')
            ->assertOk()
            // Everything unusable was dropped, which leaves nothing asked for at all.
            ->assertSee('Popular right now');
    }
}
