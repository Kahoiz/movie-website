<?php

namespace Tests\Unit;

use App\DTO\MediaSummary;
use App\DTO\SearchResult;
use App\Enums\MediaType;
use App\Support\SearchQuery;
use App\Support\TitleSearch;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TitleSearchTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $state
     */
    private function search(array $state, int $page = 1): SearchResult
    {
        return app(TitleSearch::class)->run(SearchQuery::fromState($state), $page);
    }

    /**
     * One TMDB result row.
     *
     * @param  array<int, int>  $genreIds
     * @return array<string, mixed>
     */
    private function row(int $id, string $title, array $genreIds = [18], string $date = '2005-01-01', float $vote = 7.5): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'name' => $title,
            'poster_path' => '/p.jpg',
            'genre_ids' => $genreIds,
            'release_date' => $date,
            'first_air_date' => $date,
            'vote_average' => $vote,
            'original_language' => 'en',
            'popularity' => 10,
        ];
    }

    /**
     * A TMDB /person payload whose TV credits are the given rows.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function person(int $id, string $name, array $rows): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'known_for_department' => 'Acting',
            'combined_credits' => [
                'cast' => array_map(
                    fn (array $row) => $row + ['media_type' => 'tv', 'character' => 'Someone', 'episode_count' => 8],
                    $rows,
                ),
                'crew' => [],
            ],
        ];
    }

    public function test_a_filtered_query_goes_straight_to_discover(): void
    {
        Http::fake(['*/discover/movie*' => Http::response([
            'page' => 1,
            'total_pages' => 4,
            'total_results' => 80,
            'results' => [$this->row(1, 'Heat')],
        ])]);

        $result = $this->search(['mediaType' => MediaType::Movie, 'genreIds' => [28]]);

        $this->assertSame(80, $result->page->totalResults);
        $this->assertSame(4, $result->page->totalPages);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'discover/movie')
            && str_contains(urldecode($request->url()), 'with_genres=28'));
    }

    public function test_movies_narrowed_by_an_actor_stay_on_discover(): void
    {
        // Movie discover has with_cast, so this must not fall back to reading credit lists.
        Http::fake([
            '*/discover/movie*' => Http::response([
                'page' => 1, 'total_pages' => 1, 'total_results' => 1,
                'results' => [$this->row(1, 'Oppenheimer')],
            ]),
            '*/person/*' => Http::response([], 404),
        ]);

        $result = $this->search(['mediaType' => MediaType::Movie, 'castIds' => [2037]]);

        $this->assertSame(1, $result->page->totalResults);

        Http::assertSent(fn (Request $request) => str_contains(urldecode($request->url()), 'with_cast=2037'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/person/'));
    }

    public function test_series_by_actor_come_from_that_actors_own_credits(): void
    {
        // TMDB's TV discover has no cast parameter at all, so this must not go near it.
        Http::fake([
            '*/person/111*' => Http::response($this->person(111, 'Pedro Pascal', [
                $this->row(10, 'The Last of Us'),
                $this->row(11, 'Narcos'),
            ])),
            '*/discover/tv*' => Http::response(['results' => []]),
        ]);

        $result = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [111]]);

        $this->assertSame(2, $result->page->totalResults);
        $this->assertEqualsCanonicalizing(
            ['The Last of Us', 'Narcos'],
            $result->page->items->map(fn (MediaSummary $item) => $item->title)->all(),
        );

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'discover/tv'));
    }

    public function test_two_actors_narrow_to_the_series_they_are_both_in(): void
    {
        Http::fake([
            '*/person/111*' => Http::response($this->person(111, 'One', [
                $this->row(10, 'Shared Show'),
                $this->row(11, 'Only Hers'),
            ])),
            '*/person/222*' => Http::response($this->person(222, 'Two', [
                $this->row(10, 'Shared Show'),
                $this->row(12, 'Only Theirs'),
            ])),
        ]);

        $result = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [111, 222]]);

        $this->assertSame(1, $result->page->totalResults);
        $this->assertSame('Shared Show', $result->page->items->first()->title);
    }

    public function test_filters_still_apply_to_series_found_through_credits(): void
    {
        Http::fake(['*/person/111*' => Http::response($this->person(111, 'One', [
            $this->row(10, 'A Drama', [18], '2019-01-01'),
            $this->row(11, 'A Comedy', [35], '2019-01-01'),
            $this->row(12, 'An Old Drama', [18], '1998-01-01'),
        ]))]);

        $result = $this->search([
            'mediaType' => MediaType::Tv,
            'castIds' => [111],
            'genreIds' => [18],
            'fromYear' => 2010,
        ]);

        $this->assertSame(1, $result->page->totalResults);
        $this->assertSame('A Drama', $result->page->items->first()->title);
    }

    public function test_an_unknown_person_narrows_to_nothing_rather_than_being_ignored(): void
    {
        Http::fake(['*/person/999*' => Http::response([], 404)]);

        $result = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [999]]);

        $this->assertSame(0, $result->page->totalResults);
    }

    public function test_credits_results_are_sliced_into_pages_of_twenty(): void
    {
        $rows = [];
        for ($id = 1; $id <= 25; $id++) {
            $rows[] = $this->row($id, "Show {$id}");
        }

        Http::fake(['*/person/111*' => Http::response($this->person(111, 'Prolific', $rows))]);

        $first = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [111]]);
        $second = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [111]], page: 2);

        $this->assertSame(2, $first->page->totalPages);
        $this->assertCount(20, $first->page->items);
        $this->assertCount(5, $second->page->items);
        $this->assertSame(2, $second->page->page);
    }

    public function test_a_page_beyond_the_end_is_clamped_to_the_last_one(): void
    {
        Http::fake(['*/person/111*' => Http::response($this->person(111, 'One', [
            $this->row(10, 'Only Show'),
        ]))]);

        $result = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [111]], page: 99);

        $this->assertSame(1, $result->page->page);
        $this->assertCount(1, $result->page->items);
    }

    public function test_series_found_through_credits_say_where_they_came_from(): void
    {
        Http::fake(['*/person/111*' => Http::response($this->person(111, 'One', [
            $this->row(10, 'A Show'),
        ]))]);

        $result = $this->search(['mediaType' => MediaType::Tv, 'castIds' => [111]]);

        // A chip that reads like a cast filter must not quietly return crew and guest credits too.
        $this->assertStringContainsString('credit list', $result->notices->first());
    }

    public function test_movies_narrowed_by_an_actor_carry_no_such_caveat(): void
    {
        Http::fake(['*/discover/movie*' => Http::response([
            'page' => 1, 'total_pages' => 1, 'total_results' => 1,
            'results' => [$this->row(1, 'Oppenheimer')],
        ])]);

        // TMDB filters this one itself, so there is nothing to explain.
        $this->assertTrue($this->search(['mediaType' => MediaType::Movie, 'castIds' => [2037]])->notices->isEmpty());
    }

    public function test_a_length_filter_on_series_is_explained_rather_than_dropped_silently(): void
    {
        Http::fake(['*/discover/tv*' => Http::response([
            'page' => 1, 'total_pages' => 1, 'total_results' => 1,
            'results' => [$this->row(1, 'Some Show')],
        ])]);

        $result = $this->search(['mediaType' => MediaType::Tv, 'genreIds' => [18], 'runtime' => 'short']);

        $this->assertStringContainsString('only records a runtime for movies', $result->notices->first());
    }

    public function test_a_fully_applicable_query_says_nothing(): void
    {
        Http::fake(['*/discover/movie*' => Http::response([
            'page' => 1, 'total_pages' => 1, 'total_results' => 1,
            'results' => [$this->row(1, 'Up')],
        ])]);

        $result = $this->search(['mediaType' => MediaType::Movie, 'genreIds' => [35], 'runtime' => 'short']);

        $this->assertTrue($result->notices->isEmpty());
    }

    public function test_an_empty_query_is_the_whole_catalogue_in_sort_order(): void
    {
        Http::fake(['*/discover/movie*' => Http::response([
            'page' => 1, 'total_pages' => 500, 'total_results' => 10000,
            'results' => [$this->row(1, 'Something Popular')],
        ])]);

        $result = $this->search(['mediaType' => MediaType::Movie]);

        // Nothing narrowed still has an answer — it is what the search page opens on.
        $this->assertSame(1, $result->page->items->count());
        Http::assertSent(fn (Request $request) => str_contains(urldecode($request->url()), 'sort_by=popularity.desc'));
    }
}
