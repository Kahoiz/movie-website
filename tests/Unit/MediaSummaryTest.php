<?php

namespace Tests\Unit;

use App\DTO\MediaSummary;
use App\Enums\MediaType;
use Tests\TestCase;

class MediaSummaryTest extends TestCase
{
    public function test_it_builds_a_movie_summary_from_a_tmdb_row(): void
    {
        $summary = MediaSummary::fromArray([
            'id' => 550,
            'title' => 'Fight Club',
            'poster_path' => '/poster.jpg',
        ], MediaType::Movie);

        $this->assertSame(550, $summary->id);
        $this->assertSame(MediaType::Movie, $summary->mediaType);
        $this->assertSame('Fight Club', $summary->title);
        $this->assertSame('https://image.tmdb.org/t/p/w500/poster.jpg', $summary->posterUrl());
        $this->assertSame('/movie/550', $summary->detailUrl());
    }

    public function test_it_builds_a_series_summary_using_name_and_series_url(): void
    {
        // TMDB exposes the display name as "name" (not "title") for series.
        $summary = MediaSummary::fromArray([
            'id' => 1399,
            'name' => 'Game of Thrones',
            'poster_path' => '/got.jpg',
        ], MediaType::Tv);

        $this->assertSame('Game of Thrones', $summary->title);
        $this->assertSame(MediaType::Tv, $summary->mediaType);
        $this->assertSame('/series/1399', $summary->detailUrl());
    }

    public function test_poster_url_is_null_when_the_row_has_no_poster(): void
    {
        $summary = MediaSummary::fromArray([
            'id' => 1,
            'title' => 'No Poster',
            'poster_path' => null,
        ], MediaType::Movie);

        $this->assertNull($summary->posterUrl());
    }

    public function test_poster_url_honours_a_requested_size(): void
    {
        $summary = MediaSummary::fromArray([
            'id' => 2,
            'title' => 'Sized',
            'poster_path' => '/sized.jpg',
        ], MediaType::Movie);

        $this->assertSame('https://image.tmdb.org/t/p/w200/sized.jpg', $summary->posterUrl('w200'));
    }
}
