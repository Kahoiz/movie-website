<?php

namespace Tests\Unit;

use App\DTO\MediaDetail;
use App\DTO\Member;
use App\Enums\MediaType;
use Tests\TestCase;

class MediaDetailTest extends TestCase
{
    public function test_it_builds_a_movie_detail_from_a_tmdb_response(): void
    {
        $detail = MediaDetail::fromArray([
            'id' => 550,
            'title' => 'Fight Club',
            'overview' => 'A ticking-time-bomb insomniac…',
            'release_date' => '1999-10-15',
            'vote_average' => 8.433,
            'poster_path' => '/poster.jpg',
            'backdrop_path' => '/backdrop.jpg',
            'genres' => [
                ['id' => 18, 'name' => 'Drama'],
                ['id' => 53, 'name' => 'Thriller'],
            ],
            'credits' => [
                'cast' => [
                    ['name' => 'Brad Pitt', 'character' => 'Tyler Durden', 'profile_path' => '/bp.jpg'],
                    ['name' => 'Edward Norton', 'character' => 'The Narrator', 'profile_path' => null],
                ],
                'crew' => [
                    ['name' => 'Jim Uhls', 'job' => 'Writer', 'profile_path' => '/ju.jpg'],
                    ['name' => 'David Fincher', 'job' => 'Director', 'profile_path' => '/df.jpg'],
                    ['name' => 'Some Gaffer', 'job' => 'Gaffer'],
                ],
            ],
            'videos' => [
                'results' => [
                    ['site' => 'YouTube', 'type' => 'Teaser', 'key' => 'teaser1'],
                    ['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'trailer1'],
                ],
            ],
        ], MediaType::Movie);

        $this->assertSame(550, $detail->id);
        $this->assertSame(MediaType::Movie, $detail->mediaType);
        $this->assertSame('Fight Club', $detail->title);
        $this->assertSame(1999, $detail->year);
        $this->assertTrue($detail->hasScore());
        $this->assertSame('8.4', $detail->scoreLabel());
        $this->assertSame(['Drama', 'Thriller'], $detail->genres->all());
        $this->assertSame(['David Fincher'], $detail->directors->all());
        $this->assertSame('Director', $detail->directorsLabel());

        // Crew keeps only key jobs (the gaffer is dropped) and orders the director ahead of the
        // writer, regardless of TMDB's original order.
        $this->assertCount(2, $detail->crew);
        $this->assertInstanceOf(Member::class, $detail->crew->first());
        $this->assertSame('David Fincher', $detail->crew->first()->name);
        $this->assertSame('Director', $detail->crew->first()->role);
        $this->assertSame('https://image.tmdb.org/t/p/w185/df.jpg', $detail->crew->first()->profileUrl());
        $this->assertSame('Jim Uhls', $detail->crew->last()->name);
        $this->assertSame('Writer', $detail->crew->last()->role);
        $this->assertSame('https://image.tmdb.org/t/p/w500/poster.jpg', $detail->posterUrl());
        $this->assertSame('https://image.tmdb.org/t/p/w1280/backdrop.jpg', $detail->backdropUrl());

        // Prefers the YouTube "Trailer" over the teaser that came first.
        $this->assertSame('https://www.youtube.com/watch?v=trailer1', $detail->trailerUrl());
        $this->assertSame('https://www.youtube-nocookie.com/embed/trailer1', $detail->trailerEmbedUrl());

        $this->assertCount(2, $detail->cast);
        $this->assertInstanceOf(Member::class, $detail->cast->first());
        $this->assertSame('Brad Pitt', $detail->cast->first()->name);
        $this->assertSame('Tyler Durden', $detail->cast->first()->role);
        $this->assertSame('https://image.tmdb.org/t/p/w185/bp.jpg', $detail->cast->first()->profileUrl());
        $this->assertNull($detail->cast->last()->profileUrl());
    }

    public function test_it_builds_a_series_detail_using_name_air_date_and_creators(): void
    {
        $detail = MediaDetail::fromArray([
            'id' => 1399,
            'name' => 'Game of Thrones',
            'overview' => 'Seven noble families fight…',
            'first_air_date' => '2011-04-17',
            'poster_path' => '/got.jpg',
            'backdrop_path' => null,
            'genres' => [['id' => 10765, 'name' => 'Sci-Fi & Fantasy']],
            'created_by' => [
                ['name' => 'David Benioff'],
                ['name' => 'D. B. Weiss'],
            ],
            'credits' => ['cast' => [], 'crew' => []],
            'videos' => ['results' => []],
        ], MediaType::Tv);

        $this->assertSame('Game of Thrones', $detail->title);
        $this->assertSame(MediaType::Tv, $detail->mediaType);
        $this->assertSame(2011, $detail->year);
        $this->assertSame(['David Benioff', 'D. B. Weiss'], $detail->directors->all());
        $this->assertSame('Creators', $detail->directorsLabel());
        $this->assertNull($detail->backdropUrl());
        $this->assertNull($detail->trailerUrl());
        $this->assertNull($detail->trailerEmbedUrl());
        $this->assertTrue($detail->crew->isEmpty());
    }

    public function test_crew_keeps_one_row_per_person_under_their_highest_priority_job(): void
    {
        $detail = MediaDetail::fromArray([
            'id' => 3,
            'title' => 'Multi-hat',
            'credits' => [
                'cast' => [],
                'crew' => [
                    ['name' => 'Jane Doe', 'job' => 'Writer', 'profile_path' => null],
                    ['name' => 'Jane Doe', 'job' => 'Director', 'profile_path' => null],
                    ['name' => 'Jane Doe', 'job' => 'Producer', 'profile_path' => null],
                ],
            ],
            'videos' => ['results' => []],
        ], MediaType::Movie);

        $this->assertCount(1, $detail->crew);
        $this->assertSame('Jane Doe', $detail->crew->first()->name);
        $this->assertSame('Director', $detail->crew->first()->role);
    }

    public function test_all_key_crew_are_kept_uncapped(): void
    {
        $crew = [];
        for ($i = 0; $i < 10; $i++) {
            $crew[] = ['name' => "Producer {$i}", 'job' => 'Producer', 'profile_path' => null];
        }

        $detail = MediaDetail::fromArray([
            'id' => 4,
            'title' => 'Many Producers',
            'credits' => ['cast' => [], 'crew' => $crew],
            'videos' => ['results' => []],
        ], MediaType::Movie);

        // Every key-role crew member is kept — only minor jobs are filtered out, nothing is capped.
        $this->assertCount(10, $detail->crew);
    }

    public function test_it_handles_missing_or_blank_dates_and_falls_back_across_videos(): void
    {
        $detail = MediaDetail::fromArray([
            'id' => 1,
            'title' => 'Mystery',
            'overview' => '',
            'release_date' => '',
            'genres' => [],
            'credits' => ['cast' => [], 'crew' => []],
            'videos' => [
                'results' => [
                    // No YouTube "Trailer" available, so it falls back to any YouTube video…
                    ['site' => 'Vimeo', 'type' => 'Trailer', 'key' => 'vimeo1'],
                    ['site' => 'YouTube', 'type' => 'Clip', 'key' => 'clip1'],
                ],
            ],
        ], MediaType::Movie);

        $this->assertNull($detail->year);
        $this->assertFalse($detail->hasScore());  // no vote_average → treated as unscored
        $this->assertSame('', $detail->overview);
        $this->assertTrue($detail->genres->isEmpty());
        $this->assertSame('https://www.youtube.com/watch?v=clip1', $detail->trailerUrl());
    }

    public function test_the_full_cast_is_kept_uncapped(): void
    {
        $cast = [];
        for ($i = 0; $i < 30; $i++) {
            $cast[] = ['name' => "Actor {$i}", 'character' => "Role {$i}", 'profile_path' => null];
        }

        $detail = MediaDetail::fromArray([
            'id' => 2,
            'title' => 'Crowded',
            'credits' => ['cast' => $cast, 'crew' => []],
            'videos' => ['results' => []],
        ], MediaType::Movie);

        $this->assertCount(30, $detail->cast);
        $this->assertSame('Actor 0', $detail->cast->first()->name);
        $this->assertSame('Actor 29', $detail->cast->last()->name);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function detailWith(array $extra, MediaType $type = MediaType::Movie): MediaDetail
    {
        return MediaDetail::fromArray(array_merge([
            'id' => 550,
            'title' => 'A Title',
            'genres' => [],
            'credits' => ['cast' => [], 'crew' => []],
            'videos' => ['results' => []],
        ], $extra), $type);
    }

    public function test_it_names_the_original_language(): void
    {
        // TMDB gives a bare ISO code; the page needs a word.
        $this->assertSame('English', $this->detailWith(['original_language' => 'en'])->languageName());
        $this->assertSame('Japanese', $this->detailWith(['original_language' => 'ja'])->languageName());
    }

    public function test_an_unrecognised_language_code_falls_back_to_the_code(): void
    {
        // TMDB occasionally uses codes outside the standard; showing "XX" beats showing nothing.
        $this->assertSame('XX', $this->detailWith(['original_language' => 'xx'])->languageName());
    }

    public function test_the_language_is_null_when_tmdb_has_none(): void
    {
        $this->assertNull($this->detailWith([])->languageName());
    }

    public function test_it_humanises_the_release_status(): void
    {
        $this->assertSame('Released', $this->detailWith(['status' => 'Released'])->statusLabel());
        $this->assertSame('Coming soon', $this->detailWith(['status' => 'Post Production'])->statusLabel());
        $this->assertSame('In production', $this->detailWith(['status' => 'In Production'])->statusLabel());
        $this->assertSame('Cancelled', $this->detailWith(['status' => 'Canceled'])->statusLabel());
    }

    public function test_it_humanises_series_specific_statuses(): void
    {
        $series = fn (string $status) => $this->detailWith(['status' => $status], MediaType::Tv)->statusLabel();

        $this->assertSame('Returning series', $series('Returning Series'));
        $this->assertSame('Ended', $series('Ended'));
    }

    public function test_a_future_release_date_beats_a_status_claiming_it_is_out(): void
    {
        // TMDB does not maintain `status` reliably for upcoming films — Spider-Man: Brand New Day
        // was marked "Released" with a 2026 release date. The date is the fact, status is a claim.
        $detail = $this->detailWith([
            'status' => 'Released',
            'release_date' => now()->addYear()->toDateString(),
        ]);

        $this->assertFalse($detail->isReleased());
        $this->assertSame('Coming soon', $detail->statusLabel());
    }

    public function test_a_past_release_date_is_treated_as_released(): void
    {
        $detail = $this->detailWith([
            'status' => 'Released',
            'release_date' => '1999-10-15',
        ]);

        $this->assertTrue($detail->isReleased());
        $this->assertSame('Released', $detail->statusLabel());
    }

    public function test_a_series_that_has_not_aired_yet_is_not_released(): void
    {
        $detail = $this->detailWith([
            'status' => 'Returning Series',
            'first_air_date' => now()->addMonths(6)->toDateString(),
        ], MediaType::Tv);

        $this->assertFalse($detail->isReleased());
        $this->assertSame('Coming soon', $detail->statusLabel());
    }

    public function test_with_no_date_at_all_the_status_is_trusted(): void
    {
        // Nothing to check the claim against, so the claim stands.
        $detail = $this->detailWith(['status' => 'Planned']);

        $this->assertSame('Planned', $detail->statusLabel());
    }

    public function test_an_unknown_status_is_passed_through_rather_than_dropped(): void
    {
        // TMDB can add values; showing the raw one beats silently hiding the field.
        $this->assertSame('Something New', $this->detailWith(['status' => 'Something New'])->statusLabel());
    }

    public function test_the_status_is_null_when_tmdb_has_none(): void
    {
        $this->assertNull($this->detailWith([])->statusLabel());
    }
}
