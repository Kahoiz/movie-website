<?php

namespace Tests\Feature;

use App\Livewire\GenreShow;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GenrePageTest extends TestCase
{
    private function fakeTmdb(int $totalPages = 3): void
    {
        Http::fake([
            '*/genre/movie/list*' => Http::response([
                'genres' => [['id' => 28, 'name' => 'Action']],
            ], 200),
            '*/discover/movie*' => Http::response([
                'page' => 1,
                'total_pages' => $totalPages,
                'total_results' => 1234,
                'results' => [
                    ['id' => 550, 'title' => 'Fight Club', 'poster_path' => '/a.jpg'],
                    ['id' => 807, 'title' => 'Se7en', 'poster_path' => '/b.jpg'],
                ],
            ], 200),
        ]);
    }

    public function test_it_shows_the_genre_title_count_and_titles(): void
    {
        $this->fakeTmdb();

        $this->get('/genre/movie/28')
            ->assertOk()
            ->assertSee('Action')
            ->assertSee('1,234 titles')
            ->assertSee('Fight Club')
            ->assertSee('Se7en');
    }

    public function test_it_redirects_to_the_frontpage_for_an_unknown_media_type(): void
    {
        $this->get('/genre/podcast/28')
            ->assertRedirect(url('/'))
            ->assertSessionHas('toast', "That page doesn't exist.");
    }

    public function test_it_redirects_to_the_frontpage_for_an_unknown_genre_id(): void
    {
        $this->fakeTmdb();

        // 999 is not in the faked genre list, for either media type.
        $this->get('/genre/movie/999')
            ->assertRedirect(url('/'))
            ->assertSessionHas('toast', "We couldn't find that genre.");
        $this->get('/genre/series/999')->assertRedirect(url('/'));
    }

    public function test_pagination_controls_move_between_pages(): void
    {
        $this->fakeTmdb(totalPages: 3);

        Livewire::test(GenreShow::class, ['type' => 'movie', 'id' => 28])
            ->assertSet('page', 1)
            ->assertSee('Page 1 of 3')
            ->call('nextPage')
            ->assertSet('page', 2)
            ->call('nextPage')
            ->assertSet('page', 3)
            ->call('nextPage')            // already on the last page…
            ->assertSet('page', 3)        // …so it stays clamped at the total
            ->call('previousPage')
            ->assertSet('page', 2);
    }

    public function test_previous_page_never_drops_below_one(): void
    {
        $this->fakeTmdb();

        Livewire::test(GenreShow::class, ['type' => 'movie', 'id' => 28])
            ->call('previousPage')
            ->assertSet('page', 1);
    }

    public function test_prefetch_warms_the_upcoming_pages(): void
    {
        $this->fakeTmdb(totalPages: 10);

        Livewire::test(GenreShow::class, ['type' => 'movie', 'id' => 28])
            ->call('prefetchAround');

        // From page 1 it should have warmed pages 2, 3 and 4 (PREFETCH_AHEAD = 3).
        foreach ([2, 3, 4] as $page) {
            Http::assertSent(fn ($request) => str_contains($request->url(), '/discover/movie')
                && (int) $request['page'] === $page);
        }

        // …and not reach beyond the prefetch window.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/discover/movie')
            && (int) $request['page'] === 5);
    }
}
