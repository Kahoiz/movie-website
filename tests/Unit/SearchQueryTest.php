<?php

namespace Tests\Unit;

use App\DTO\MediaSummary;
use App\Enums\MediaType;
use App\Support\SearchQuery;
use Tests\TestCase;

class SearchQueryTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $state
     */
    private function makeQuery(array $state = []): SearchQuery
    {
        return SearchQuery::fromState($state + ['mediaType' => MediaType::Movie]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function title(array $data): MediaSummary
    {
        return MediaSummary::fromArray($data + ['id' => 1, 'title' => 'A title'], MediaType::Movie);
    }

    public function test_an_untouched_query_is_empty(): void
    {
        $this->assertTrue($this->makeQuery()->isEmpty());
        $this->assertSame(0, $this->makeQuery()->activeCount());
    }

    public function test_every_chip_counts_towards_the_active_filter_count(): void
    {
        $query = $this->makeQuery([
            'genreIds' => [28, 53],
            'castIds' => [287],
            'fromYear' => 1990,
            'minRating' => 7,
            'runtime' => 'short',
            'language' => 'da',
        ]);

        // 2 genres + 1 person + 1 year range + 1 rating + 1 runtime + 1 language.
        $this->assertSame(7, $query->activeCount());
        $this->assertFalse($query->isEmpty());
    }

    public function test_sorting_is_not_counted_as_a_filter(): void
    {
        $this->assertTrue($this->makeQuery(['sort' => 'rating'])->isEmpty());
    }

    public function test_a_backwards_year_range_is_swapped(): void
    {
        $query = $this->makeQuery(['fromYear' => 2010, 'toYear' => 1990]);

        $this->assertSame(1990, $query->fromYear);
        $this->assertSame(2010, $query->toYear);
    }

    public function test_out_of_range_years_are_dropped(): void
    {
        $query = $this->makeQuery(['fromYear' => 1200, 'toYear' => 9999]);

        $this->assertNull($query->fromYear);
        $this->assertNull($query->toYear);
    }

    public function test_unknown_option_keys_fall_back_to_the_default(): void
    {
        $query = $this->makeQuery(['sort' => 'cheapest', 'runtime' => 'epic', 'language' => 'klingon']);

        $this->assertSame('popular', $query->sort);
        $this->assertNull($query->runtime);
        $this->assertNull($query->language);
    }

    public function test_ids_are_cast_deduplicated_and_stripped_of_junk(): void
    {
        $query = $this->makeQuery(['genreIds' => ['28', 28, 0, -3, '53'], 'castIds' => ['287', 'x']]);

        $this->assertSame([28, 53], $query->genreIds);
        $this->assertSame([287], $query->castIds);
    }

    public function test_a_zero_or_impossible_rating_is_no_rating_filter_at_all(): void
    {
        $this->assertNull($this->makeQuery(['minRating' => 0])->minRating);
        $this->assertNull($this->makeQuery(['minRating' => 99])->minRating);
        $this->assertNull($this->makeQuery(['minRating' => -2])->minRating);
        $this->assertSame(7.5, $this->makeQuery(['minRating' => 7.5])->minRating);
        // Snapped to the half-points the slider offers.
        $this->assertSame(7.5, $this->makeQuery(['minRating' => 7.6])->minRating);
    }

    public function test_discover_params_for_movies_carry_every_filter(): void
    {
        $params = $this->makeQuery([
            'genreIds' => [28, 53],
            'castIds' => [287, 819],
            'fromYear' => 1999,
            'toYear' => 2012,
            'minRating' => 7,
            'runtime' => 'short',
            'language' => 'en',
            'sort' => 'newest',
        ])->discoverParams();

        $this->assertSame('28,53', $params['with_genres']); // the default, "all", is TMDB's comma
        $this->assertSame('287,819', $params['with_cast']);
        $this->assertSame('1999-01-01', $params['primary_release_date.gte']);
        $this->assertSame('2012-12-31', $params['primary_release_date.lte']);
        $this->assertSame(7.0, $params['vote_average.gte']);
        $this->assertSame(100, $params['vote_count.gte']);
        $this->assertSame(89, $params['with_runtime.lte']);
        $this->assertSame('en', $params['with_original_language']);
        $this->assertSame('primary_release_date.desc', $params['sort_by']);
    }

    public function test_genres_default_to_matching_all_so_every_chip_narrows(): void
    {
        // The premise of the surface is that adding a filter makes the set smaller. Genres are the
        // only filter that could do the opposite, so they must not default to doing it.
        $this->assertTrue($this->makeQuery(['genreIds' => [28, 53]])->matchAllGenres);
    }

    public function test_matching_any_genre_uses_tmdbs_or_operator(): void
    {
        $params = $this->makeQuery(['genreIds' => [28, 53], 'matchAllGenres' => false])->discoverParams();

        $this->assertSame('28|53', $params['with_genres']);
    }

    public function test_the_genre_mode_survives_arriving_from_a_url_as_a_string(): void
    {
        // A plain cast would read the string "false" as true — the exact opposite of what it says.
        $this->assertFalse($this->makeQuery(['matchAllGenres' => 'false'])->matchAllGenres);
        $this->assertFalse($this->makeQuery(['matchAllGenres' => '0'])->matchAllGenres);
        $this->assertTrue($this->makeQuery(['matchAllGenres' => '1'])->matchAllGenres);
        // Anything that isn't a boolean at all falls back to the default rather than to false.
        $this->assertTrue($this->makeQuery(['matchAllGenres' => 'banana'])->matchAllGenres);
    }

    public function test_series_drop_the_parameters_tmdb_has_no_tv_equivalent_for(): void
    {
        $params = SearchQuery::fromState([
            'mediaType' => MediaType::Tv,
            'castIds' => [287],
            'runtime' => 'short',
            'fromYear' => 2000,
            'sort' => 'title',
        ])->discoverParams();

        // TV discover has neither a cast nor a runtime parameter.
        $this->assertArrayNotHasKey('with_cast', $params);
        $this->assertArrayNotHasKey('with_runtime.lte', $params);
        $this->assertArrayNotHasKey('with_runtime.gte', $params);

        // …and names its date and title fields differently.
        $this->assertSame('2000-01-01', $params['first_air_date.gte']);
        $this->assertSame('name.asc', $params['sort_by']);
    }

    public function test_matches_honours_any_and_all_genre_modes(): void
    {
        $item = $this->title(['genre_ids' => [28, 12]]);

        // "any": one shared genre is enough.
        $this->assertTrue($this->makeQuery(['genreIds' => [28, 53], 'matchAllGenres' => false])->matches($item));
        // "all" (the default): every chosen genre has to be on the title.
        $this->assertFalse($this->makeQuery(['genreIds' => [28, 53]])->matches($item));
        $this->assertTrue($this->makeQuery(['genreIds' => [28, 12]])->matches($item));
    }

    public function test_matches_honours_the_year_range(): void
    {
        $item = $this->title(['release_date' => '2005-06-01']);

        $this->assertTrue($this->makeQuery(['fromYear' => 2000, 'toYear' => 2010])->matches($item));
        $this->assertFalse($this->makeQuery(['fromYear' => 2006])->matches($item));
        $this->assertFalse($this->makeQuery(['toYear' => 2004])->matches($item));
    }

    public function test_an_undated_title_falls_outside_every_year_range(): void
    {
        $this->assertFalse($this->makeQuery(['fromYear' => 1900])->matches($this->title(['release_date' => ''])));
    }

    public function test_an_unrated_title_is_not_treated_as_rated_zero(): void
    {
        $unrated = $this->title(['vote_average' => 0]);

        $this->assertNull($unrated->voteAverage);
        $this->assertFalse($this->makeQuery(['minRating' => 1])->matches($unrated));
    }

    public function test_matches_honours_rating_and_language(): void
    {
        $item = $this->title(['vote_average' => 7.4, 'original_language' => 'da']);

        $this->assertTrue($this->makeQuery(['minRating' => 7])->matches($item));
        $this->assertFalse($this->makeQuery(['minRating' => 8])->matches($item));
        $this->assertTrue($this->makeQuery(['language' => 'da'])->matches($item));
        $this->assertFalse($this->makeQuery(['language' => 'en'])->matches($item));
    }

    public function test_local_sorting_orders_the_way_the_chosen_sort_reads(): void
    {
        $older = $this->title(['release_date' => '1999-01-01', 'vote_average' => 8.5, 'title' => 'Zodiac']);
        $newer = $this->title(['release_date' => '2020-01-01', 'vote_average' => 6.0, 'title' => 'Apollo']);

        $this->assertLessThan(
            $this->makeQuery(['sort' => 'newest'])->sortValue($older),
            $this->makeQuery(['sort' => 'newest'])->sortValue($newer),
        );
        $this->assertLessThan(
            $this->makeQuery(['sort' => 'rating'])->sortValue($newer),
            $this->makeQuery(['sort' => 'rating'])->sortValue($older),
        );
        $this->assertLessThan(
            $this->makeQuery(['sort' => 'title'])->sortValue($older),
            $this->makeQuery(['sort' => 'title'])->sortValue($newer),
        );
    }
}
