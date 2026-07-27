<?php

namespace Tests\Unit;

use App\Enums\MediaType;
use PHPUnit\Framework\TestCase;

class MediaTypeTest extends TestCase
{
    public function test_it_resolves_a_movie_url_segment(): void
    {
        $this->assertSame(MediaType::Movie, MediaType::fromRouteSegment('movie'));
    }

    public function test_it_resolves_a_series_url_segment(): void
    {
        $this->assertSame(MediaType::Tv, MediaType::fromRouteSegment('series'));
    }

    public function test_it_rejects_tmdbs_own_word_for_series(): void
    {
        // "tv" is what TMDB and the database call it — it is deliberately not a URL segment, so
        // /genre/tv/123 is not a valid address for this site.
        $this->assertNull(MediaType::fromRouteSegment('tv'));
    }

    public function test_it_rejects_anything_else(): void
    {
        $this->assertNull(MediaType::fromRouteSegment('books'));
        $this->assertNull(MediaType::fromRouteSegment(''));
        $this->assertNull(MediaType::fromRouteSegment(null));
    }

    public function test_every_case_survives_a_round_trip_through_its_url_segment(): void
    {
        // Guards the two halves of the mapping against drifting apart: add a case and forget the
        // inverse, and this fails.
        foreach (MediaType::cases() as $case) {
            $this->assertSame(
                $case,
                MediaType::fromRouteSegment($case->routeSegment()),
                "{$case->name} does not survive a round trip through its route segment",
            );
        }
    }
}
