<?php

namespace Tests\Unit;

use App\DTO\PersonDetail;
use App\Enums\MediaType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PersonDetailTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'id' => 287,
            'name' => 'Brad Pitt',
            'profile_path' => '/bp.jpg',
            'known_for_department' => 'Acting',
            'birthday' => '1963-12-18',
            'deathday' => null,
            'place_of_birth' => 'Shawnee, Oklahoma, USA',
            'combined_credits' => ['cast' => [], 'crew' => []],
        ], $overrides);
    }

    public function test_it_builds_the_profile_from_a_tmdb_person(): void
    {
        $person = PersonDetail::fromArray($this->payload());

        $this->assertSame(287, $person->id);
        $this->assertSame('Brad Pitt', $person->name);
        $this->assertSame('Acting', $person->knownForDepartment);
        $this->assertSame('https://image.tmdb.org/t/p/w342/bp.jpg', $person->profileUrl());
    }

    public function test_the_backdrop_comes_from_their_most_popular_role(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Minor', 'media_type' => 'movie', 'character' => 'A', 'backdrop_path' => '/minor.jpg', 'popularity' => 10],
                    ['id' => 2, 'title' => 'Famous', 'media_type' => 'movie', 'character' => 'B', 'backdrop_path' => '/famous.jpg', 'popularity' => 99],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('/famous.jpg', $person->backdropPath);
        $this->assertSame('https://image.tmdb.org/t/p/w1280/famous.jpg', $person->backdropUrl());
    }

    public function test_a_filtered_talk_show_never_supplies_the_backdrop(): void
    {
        // Sorted by raw popularity the late-night shows win, so an actor's page would be headed by
        // a chat-show set unless the backdrop is picked after filtering.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'name' => 'Jimmy Kimmel Live!', 'media_type' => 'tv', 'genre_ids' => [10767], 'character' => 'Self', 'backdrop_path' => '/talk.jpg', 'popularity' => 99],
                    ['id' => 2, 'title' => 'Fight Club', 'media_type' => 'movie', 'character' => 'Tyler', 'backdrop_path' => '/fc.jpg', 'popularity' => 50],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('/fc.jpg', $person->backdropPath);
    }

    public function test_a_directors_backdrop_comes_from_their_directing_not_their_acting(): void
    {
        // Directors often have bit-part acting credits; the page should be headed by what they are
        // actually known for, which known_for_department tells us.
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Directing',
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'A Bit Part', 'media_type' => 'movie', 'character' => 'Man', 'backdrop_path' => '/bitpart.jpg', 'popularity' => 99]],
                'crew' => [['id' => 2, 'title' => 'Se7en', 'media_type' => 'movie', 'job' => 'Director', 'backdrop_path' => '/se7en.jpg', 'popularity' => 40]],
            ],
        ]));

        $this->assertSame('/se7en.jpg', $person->backdropPath);
    }

    public function test_an_actors_backdrop_comes_from_their_acting_not_their_crew_work(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Acting',
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Fight Club', 'media_type' => 'movie', 'character' => 'Tyler', 'backdrop_path' => '/fc.jpg', 'popularity' => 40]],
                'crew' => [['id' => 2, 'title' => 'Produced Thing', 'media_type' => 'movie', 'job' => 'Producer', 'backdrop_path' => '/prod.jpg', 'popularity' => 99]],
            ],
        ]));

        $this->assertSame('/fc.jpg', $person->backdropPath);
    }

    public function test_a_director_with_no_acting_credits_still_gets_a_backdrop(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [],
                'crew' => [['id' => 1, 'title' => 'Se7en', 'media_type' => 'movie', 'job' => 'Director', 'backdrop_path' => '/se7en.jpg', 'popularity' => 40]],
            ],
        ]));

        $this->assertSame('/se7en.jpg', $person->backdropPath);
    }

    public function test_the_backdrop_is_null_when_no_credit_has_one(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Bare', 'media_type' => 'movie', 'character' => 'A', 'popularity' => 10]],
                'crew' => [],
            ],
        ]));

        $this->assertNull($person->backdropPath);
        $this->assertNull($person->backdropUrl());
    }

    public function test_it_reports_the_years_they_have_been_active(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Early', 'media_type' => 'movie', 'release_date' => '1987-05-01', 'character' => 'A'],
                    ['id' => 2, 'name' => 'Recent', 'media_type' => 'tv', 'first_air_date' => '2025-01-01', 'character' => 'B', 'episode_count' => 6],
                ],
                'crew' => [
                    ['id' => 3, 'title' => 'Middle', 'media_type' => 'movie', 'release_date' => '2004-03-01', 'job' => 'Producer'],
                ],
            ],
        ]));

        $this->assertSame(1987, $person->firstCreditYear);
        $this->assertSame(2025, $person->lastCreditYear);
        $this->assertSame('1987–2025', $person->activeYears());
    }

    public function test_a_single_year_of_work_is_not_shown_as_a_range(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Only', 'media_type' => 'movie', 'release_date' => '2020-01-01', 'character' => 'A']],
                'crew' => [],
            ],
        ]));

        $this->assertSame('2020', $person->activeYears());
    }

    public function test_active_years_is_null_when_no_credit_has_a_date(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Undated', 'media_type' => 'movie', 'character' => 'A']],
                'crew' => [],
            ],
        ]));

        $this->assertNull($person->activeYears());
    }

    public function test_it_reports_the_country_from_the_place_of_birth(): void
    {
        // TMDB has no nationality field, so the country is taken off the end of place_of_birth.
        $this->assertSame('USA', PersonDetail::fromArray($this->payload())->birthCountry());
    }

    public function test_the_country_is_null_when_the_birthplace_is_unknown(): void
    {
        $person = PersonDetail::fromArray($this->payload(['place_of_birth' => null]));

        $this->assertNull($person->birthCountry());
    }

    public function test_it_calculates_a_living_persons_age(): void
    {
        $person = PersonDetail::fromArray($this->payload(['birthday' => now()->subYears(40)->subDay()->toDateString()]));

        $this->assertSame(40, $person->age());
        $this->assertFalse($person->isDeceased());
    }

    public function test_it_calculates_age_at_death_rather_than_age_today(): void
    {
        // Counting to today would quietly keep ageing someone who has died.
        $person = PersonDetail::fromArray($this->payload([
            'birthday' => '1920-01-01',
            'deathday' => '1980-01-01',
        ]));

        $this->assertSame(60, $person->age());
        $this->assertTrue($person->isDeceased());
    }

    public function test_age_is_null_when_the_birthday_is_unknown(): void
    {
        $this->assertNull(PersonDetail::fromArray($this->payload(['birthday' => null]))->age());
    }

    public function test_it_splits_credits_into_acting_and_crew(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 550, 'title' => 'Fight Club', 'media_type' => 'movie', 'character' => 'Tyler Durden', 'popularity' => 90],
                ],
                'crew' => [
                    ['id' => 807, 'title' => 'Se7en', 'media_type' => 'movie', 'job' => 'Producer', 'popularity' => 50],
                ],
            ],
        ]));

        $this->assertCount(1, $person->acting);
        $this->assertCount(1, $person->crew);
        $this->assertSame('Fight Club', $person->acting->first()['summary']->title);
        $this->assertSame('Tyler Durden', $person->acting->first()['role']);
        $this->assertSame('Producer', $person->crew->first()['role']);
    }

    public function test_series_credits_link_to_the_series_path(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1399, 'name' => 'Game of Thrones', 'media_type' => 'tv', 'character' => 'Ned', 'popularity' => 80],
                ],
                'crew' => [],
            ],
        ]));

        $summary = $person->acting->first()['summary'];

        $this->assertSame(MediaType::Tv, $summary->mediaType);
        $this->assertSame('/series/1399', $summary->detailUrl());
    }

    public function test_credits_are_sorted_by_popularity(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Obscure', 'media_type' => 'movie', 'character' => 'A', 'popularity' => 2],
                    ['id' => 2, 'title' => 'Famous', 'media_type' => 'movie', 'character' => 'B', 'popularity' => 99],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('Famous', $person->acting->first()['summary']->title);
    }

    public function test_a_title_credited_twice_appears_once(): void
    {
        // TMDB lists a title once per job, so someone who wrote and directed a film appears twice.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [],
                'crew' => [
                    ['id' => 550, 'title' => 'Fight Club', 'media_type' => 'movie', 'job' => 'Director', 'popularity' => 90],
                    ['id' => 550, 'title' => 'Fight Club', 'media_type' => 'movie', 'job' => 'Writer', 'popularity' => 90],
                ],
            ],
        ]));

        $this->assertCount(1, $person->crew);
    }

    public function test_a_movie_and_a_series_sharing_an_id_are_kept_apart(): void
    {
        // TMDB ids are only unique within a media type, so the dedupe key needs both.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 550, 'title' => 'A Movie', 'media_type' => 'movie', 'character' => 'X', 'popularity' => 9],
                    ['id' => 550, 'name' => 'A Series', 'media_type' => 'tv', 'character' => 'Y', 'popularity' => 8],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertCount(2, $person->acting);
    }

    public function test_talk_news_and_reality_credits_are_dropped(): void
    {
        // Guest spots on late-night and awards shows aren't filmography and swamp the real roles.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'name' => 'Jimmy Kimmel Live!', 'media_type' => 'tv', 'genre_ids' => [10767], 'character' => 'Self', 'popularity' => 90],
                    ['id' => 2, 'name' => 'The Daily Show', 'media_type' => 'tv', 'genre_ids' => [10763], 'character' => 'Self', 'popularity' => 88],
                    ['id' => 3, 'name' => 'Golden Globe Awards', 'media_type' => 'tv', 'genre_ids' => [10764], 'character' => 'Self', 'popularity' => 86],
                    ['id' => 4, 'name' => 'True Detective', 'media_type' => 'tv', 'genre_ids' => [18, 80], 'character' => 'Rust', 'popularity' => 84],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertCount(1, $person->acting);
        $this->assertSame('True Detective', $person->acting->first()['summary']->title);
    }

    public function test_a_credit_tagged_both_comedy_and_talk_is_still_dropped(): void
    {
        // TMDB tags late-night shows Comedy as well, so the rule is "has any", not "is only".
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'name' => 'Real Time with Bill Maher', 'media_type' => 'tv', 'genre_ids' => [35, 10767], 'character' => 'Self', 'popularity' => 90],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertCount(0, $person->acting);
    }

    public function test_credits_without_genres_are_kept(): void
    {
        // Missing genre_ids must not be read as "no match for everything I filter on" going wrong.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 550, 'title' => 'Fight Club', 'media_type' => 'movie', 'character' => 'Tyler', 'popularity' => 90]],
                'crew' => [],
            ],
        ]));

        $this->assertCount(1, $person->acting);
    }

    public function test_crew_credits_are_filtered_the_same_way(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [],
                'crew' => [
                    ['id' => 1, 'name' => 'Some Talk Show', 'media_type' => 'tv', 'genre_ids' => [10767], 'job' => 'Producer', 'popularity' => 90],
                    ['id' => 2, 'title' => 'Se7en', 'media_type' => 'movie', 'job' => 'Producer', 'popularity' => 80],
                ],
            ],
        ]));

        $this->assertCount(1, $person->crew);
        $this->assertSame('Se7en', $person->crew->first()['summary']->title);
    }

    public function test_a_single_episode_guest_spot_is_a_cameo(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'name' => 'Friends', 'media_type' => 'tv', 'genre_ids' => [35], 'character' => 'Will', 'episode_count' => 1, 'popularity' => 99],
                    ['id' => 2, 'name' => 'True Detective', 'media_type' => 'tv', 'genre_ids' => [18], 'character' => 'Rust', 'episode_count' => 8, 'popularity' => 50],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame(['True Detective'], $person->acting->pluck('summary.title')->all());
        $this->assertSame(['Friends'], $person->cameos->pluck('summary.title')->all());
    }

    public function test_a_tv_credit_with_no_episode_count_is_not_assumed_to_be_a_cameo(): void
    {
        // Absent data is unknown, not evidence of a walk-on.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'name' => 'Some Show', 'media_type' => 'tv', 'genre_ids' => [18], 'character' => 'Lead', 'popularity' => 10]],
                'crew' => [],
            ],
        ]));

        $this->assertCount(1, $person->acting);
        $this->assertCount(0, $person->cameos);
    }

    public function test_an_uncredited_film_role_is_a_cameo(): void
    {
        // Films carry no episode count, but TMDB spells uncredited walk-ons out in the character.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'A Film', 'media_type' => 'movie', 'character' => 'Man at Bar (uncredited)', 'popularity' => 10]],
                'crew' => [],
            ],
        ]));

        $this->assertCount(0, $person->acting);
        $this->assertCount(1, $person->cameos);
    }

    public function test_appearing_as_themselves_is_a_cameo(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'A Documentary', 'media_type' => 'movie', 'character' => 'Self', 'popularity' => 10],
                    ['id' => 2, 'title' => 'Another One', 'media_type' => 'movie', 'character' => 'Himself', 'popularity' => 9],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertCount(0, $person->acting);
        $this->assertCount(2, $person->cameos);
    }

    public function test_crew_jobs_are_never_treated_as_cameos(): void
    {
        // Directing a single episode is still a job, not a walk-on.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [],
                'crew' => [['id' => 1, 'name' => 'A Series', 'media_type' => 'tv', 'genre_ids' => [18], 'job' => 'Director', 'episode_count' => 1, 'popularity' => 10]],
            ],
        ]));

        $this->assertCount(1, $person->crew);
        $this->assertCount(0, $person->cameos);
    }

    public function test_credits_with_an_unknown_media_type_are_dropped(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 9, 'title' => 'Mystery', 'media_type' => 'podcast', 'character' => 'Z', 'popularity' => 5]],
                'crew' => [],
            ],
        ]));

        $this->assertCount(0, $person->acting);
    }

    public function test_the_active_span_runs_from_the_first_credit_to_the_last(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Early', 'media_type' => 'movie', 'character' => 'A', 'release_date' => '1987-05-01', 'popularity' => 5],
                    ['id' => 2, 'title' => 'Late', 'media_type' => 'movie', 'character' => 'B', 'release_date' => '2025-01-01', 'popularity' => 5],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('1987–2025', $person->activeYears());
    }

    public function test_a_credit_dated_before_they_were_born_does_not_start_their_career(): void
    {
        // Archive-footage documentaries and compilations are dated to the material they reuse, so
        // without a floor Brad Pitt (born 1963) reads "Active 1953–2025".
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Old Footage', 'media_type' => 'movie', 'character' => 'Self', 'release_date' => '1953-01-01', 'popularity' => 5],
                    ['id' => 2, 'title' => 'Real Debut', 'media_type' => 'movie', 'character' => 'A', 'release_date' => '1987-05-01', 'popularity' => 5],
                    ['id' => 3, 'title' => 'Recent', 'media_type' => 'movie', 'character' => 'B', 'release_date' => '2025-01-01', 'popularity' => 5],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('1987–2025', $person->activeYears());
    }

    public function test_nothing_is_dropped_when_the_birthday_is_unknown(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'birthday' => null,
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Old', 'media_type' => 'movie', 'character' => 'A', 'release_date' => '1953-01-01', 'popularity' => 5],
                    ['id' => 2, 'title' => 'New', 'media_type' => 'movie', 'character' => 'B', 'release_date' => '2025-01-01', 'popularity' => 5],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('1953–2025', $person->activeYears());
    }

    public function test_known_for_leads_with_what_they_are_known_for(): void
    {
        // An actor who also produced: the acting credit leads even though the crew one is more
        // widely seen, because that is what the visitor recognises them for.
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Acting',
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Their Role', 'media_type' => 'movie', 'character' => 'A', 'poster_path' => '/a.jpg', 'vote_count' => 10]],
                'crew' => [['id' => 2, 'title' => 'They Produced', 'media_type' => 'movie', 'job' => 'Producer', 'poster_path' => '/b.jpg', 'vote_count' => 9999]],
            ],
        ]));

        $this->assertSame('Their Role', $person->knownFor->first()['summary']->title);
    }

    public function test_a_directors_known_for_leads_with_their_crew_work(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Directing',
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Bit Part', 'media_type' => 'movie', 'character' => 'A', 'poster_path' => '/a.jpg', 'vote_count' => 9999]],
                'crew' => [['id' => 2, 'title' => 'They Directed', 'media_type' => 'movie', 'job' => 'Director', 'poster_path' => '/b.jpg', 'vote_count' => 10]],
            ],
        ]));

        $this->assertSame('They Directed', $person->knownFor->first()['summary']->title);
    }

    public function test_known_for_ranks_by_how_widely_seen_a_title_is_not_by_popularity(): void
    {
        // The real case this exists for: a four-episode stint on a currently-trending soap outranked
        // Fight Club on Brad Pitt's page, because popularity measures the title's buzz right now.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'name' => 'Trending Soap', 'media_type' => 'tv', 'character' => 'A', 'poster_path' => '/a.jpg', 'popularity' => 500, 'vote_count' => 40, 'episode_count' => 4],
                    ['id' => 2, 'title' => 'The Famous One', 'media_type' => 'movie', 'character' => 'B', 'poster_path' => '/b.jpg', 'popularity' => 20, 'vote_count' => 28000],
                ],
                'crew' => [],
            ],
        ]));

        $this->assertSame('The Famous One', $person->knownFor->first()['summary']->title);

        // The filmography itself still leads with the trending title — the two orderings differ on
        // purpose, so the hero isn't the first row of the grid over again.
        $this->assertSame('Trending Soap', $person->acting->first()['summary']->title);
    }

    public function test_known_for_skips_credits_with_no_poster(): void
    {
        // A row of emoji fallbacks recognises nobody.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'No Artwork', 'media_type' => 'movie', 'character' => 'A', 'vote_count' => 9999],
                    ['id' => 2, 'title' => 'Has Artwork', 'media_type' => 'movie', 'character' => 'B', 'poster_path' => '/b.jpg', 'vote_count' => 10],
                ],
                'crew' => [],
            ],
        ]));

        $titles = $person->knownFor->map(fn (array $credit) => $credit['summary']->title);

        $this->assertSame(['Has Artwork'], $titles->all());
    }

    public function test_known_for_is_capped(): void
    {
        $cast = [];

        foreach (range(1, 12) as $id) {
            $cast[] = ['id' => $id, 'title' => "Film {$id}", 'media_type' => 'movie', 'character' => 'A', 'poster_path' => "/{$id}.jpg", 'vote_count' => 100 - $id, 'order' => 0];
        }

        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => ['cast' => $cast, 'crew' => []],
        ]));

        $this->assertCount(6, $person->knownFor);
        $this->assertSame('Film 1', $person->knownFor->first()['summary']->title);
    }

    public function test_a_walk_on_in_a_blockbuster_is_not_what_they_are_known_for(): void
    {
        // Brad Pitt's one-second turn in Deadpool 2 is billed 20th but the film has ~19k votes, so
        // on votes alone it outranked roles he actually carried. Billing is the only thing in
        // combined_credits that says how big the part was.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'title' => 'Blockbuster Cameo', 'media_type' => 'movie', 'character' => 'Vanisher', 'poster_path' => '/a.jpg', 'vote_count' => 19401, 'order' => 20],
                    ['id' => 2, 'title' => 'Their Lead Role', 'media_type' => 'movie', 'character' => 'A', 'poster_path' => '/b.jpg', 'vote_count' => 500, 'order' => 0],
                ],
                'crew' => [],
            ],
        ]));

        $titles = $person->knownFor->map(fn (array $credit) => $credit['summary']->title);

        $this->assertSame(['Their Lead Role'], $titles->all());
    }

    public function test_a_supporting_role_still_counts(): void
    {
        // The cut is past where a large ensemble bills a real part, not at the top two.
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'Ensemble Film', 'media_type' => 'movie', 'character' => 'A', 'poster_path' => '/a.jpg', 'vote_count' => 500, 'order' => 8]],
                'crew' => [],
            ],
        ]));

        $this->assertCount(1, $person->knownFor);
    }

    public function test_crew_credits_are_never_dropped_for_billing(): void
    {
        // A producer isn't billed at all, so applying the cast rule would empty a director's hero.
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Directing',
            'combined_credits' => [
                'cast' => [],
                'crew' => [['id' => 1, 'title' => 'They Directed', 'media_type' => 'movie', 'job' => 'Director', 'poster_path' => '/a.jpg', 'vote_count' => 500]],
            ],
        ]));

        $this->assertCount(1, $person->knownFor);
    }

    public function test_a_title_they_both_acted_in_and_crewed_on_appears_once(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 7, 'title' => 'Both Jobs', 'media_type' => 'movie', 'character' => 'A', 'poster_path' => '/a.jpg', 'vote_count' => 500]],
                'crew' => [['id' => 7, 'title' => 'Both Jobs', 'media_type' => 'movie', 'job' => 'Producer', 'poster_path' => '/a.jpg', 'vote_count' => 500]],
            ],
        ]));

        $this->assertCount(1, $person->knownFor);
    }

    public function test_known_for_is_empty_when_they_have_no_credits(): void
    {
        $this->assertTrue(PersonDetail::fromArray($this->payload())->knownFor->isEmpty());
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public static function departmentProvider(): array
    {
        return [
            'an actor leads with their roles' => ['Acting', 'acting'],
            'a director leads with what they directed' => ['Directing', 'crew'],
            'a writer leads with their crew work' => ['Writing', 'crew'],
            'an unknown department leads with crew' => ['Sound', 'crew'],
        ];
    }

    #[DataProvider('departmentProvider')]
    public function test_the_filmography_leads_with_what_they_are_known_for(string $department, string $expected): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => $department,
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'A Role', 'media_type' => 'movie', 'character' => 'A', 'popularity' => 5]],
                'crew' => [['id' => 2, 'title' => 'A Job', 'media_type' => 'movie', 'job' => 'Director', 'popularity' => 5]],
            ],
        ]));

        $sections = $person->filmography();

        $this->assertSame($expected, $sections->first()['key']);
        $this->assertTrue($sections->first()['primary']);
    }

    public function test_only_the_leading_section_is_primary(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'combined_credits' => [
                'cast' => [['id' => 1, 'title' => 'A Role', 'media_type' => 'movie', 'character' => 'A', 'popularity' => 5]],
                'crew' => [['id' => 2, 'title' => 'A Job', 'media_type' => 'movie', 'job' => 'Producer', 'popularity' => 5]],
            ],
        ]));

        $primary = $person->filmography()->filter(fn (array $section) => $section['primary']);

        $this->assertCount(1, $primary);
        $this->assertSame('acting', $primary->first()['key']);
    }

    public function test_cameos_are_always_last(): void
    {
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Directing',
            'combined_credits' => ['cast' => [], 'crew' => []],
        ]));

        $this->assertSame('cameo', $person->filmography()->last()['key']);
    }

    public function test_an_empty_leading_section_does_not_demote_everything(): void
    {
        // A director with no acting credits at all: crew still leads, and picking the primary by
        // position rather than by content would have left the whole page rendered small.
        $person = PersonDetail::fromArray($this->payload([
            'known_for_department' => 'Acting',
            'combined_credits' => [
                'cast' => [],
                'crew' => [['id' => 2, 'title' => 'A Job', 'media_type' => 'movie', 'job' => 'Director', 'popularity' => 5]],
            ],
        ]));

        $primary = $person->filmography()->filter(fn (array $section) => $section['primary']);

        $this->assertCount(1, $primary);
        $this->assertSame('crew', $primary->first()['key']);
    }

    public function test_nothing_is_primary_when_they_have_no_credits_at_all(): void
    {
        $sections = PersonDetail::fromArray($this->payload())->filmography();

        $this->assertCount(3, $sections);
        $this->assertEmpty($sections->filter(fn (array $section) => $section['primary']));
    }
}
