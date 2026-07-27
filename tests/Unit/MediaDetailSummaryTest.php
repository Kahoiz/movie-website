<?php

namespace Tests\Unit;

use App\DTO\MediaDetail;
use App\Enums\MediaType;
use PHPUnit\Framework\TestCase;

class MediaDetailSummaryTest extends TestCase
{
    public function test_it_converts_a_detail_into_a_card_summary(): void
    {
        $detail = MediaDetail::fromArray([
            'id' => 550,
            'title' => 'Fight Club',
            'poster_path' => '/poster.jpg',
        ], MediaType::Movie);

        $summary = $detail->toSummary();

        $this->assertSame(550, $summary->id);
        $this->assertSame('Fight Club', $summary->title);
        $this->assertSame(MediaType::Movie, $summary->mediaType);
        $this->assertSame('/poster.jpg', $summary->posterPath);
    }

    public function test_the_summary_links_series_to_the_series_path(): void
    {
        $detail = MediaDetail::fromArray([
            'id' => 1399,
            'name' => 'Game of Thrones',
        ], MediaType::Tv);

        $this->assertSame('/series/1399', $detail->toSummary()->detailUrl());
    }
}
