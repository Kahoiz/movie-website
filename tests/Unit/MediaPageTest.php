<?php

namespace Tests\Unit;

use App\DTO\MediaPage;
use App\DTO\MediaSummary;
use App\Enums\MediaType;
use Tests\TestCase;

class MediaPageTest extends TestCase
{
    public function test_it_maps_a_tmdb_discover_body_into_summaries_and_paging(): void
    {
        $page = MediaPage::fromArray([
            'page' => 2,
            'total_pages' => 50,
            'total_results' => 1000,
            'results' => [
                ['id' => 1, 'title' => 'First', 'poster_path' => '/a.jpg'],
                ['id' => 2, 'title' => 'Second', 'poster_path' => '/b.jpg'],
            ],
        ], MediaType::Movie);

        $this->assertCount(2, $page->items);
        $this->assertContainsOnlyInstancesOf(MediaSummary::class, $page->items);
        $this->assertSame('First', $page->items->first()->title);
        $this->assertSame(2, $page->page);
        $this->assertSame(1000, $page->totalResults);
        $this->assertSame(50, $page->totalPages);
    }

    public function test_it_defaults_gracefully_on_an_empty_body(): void
    {
        $page = MediaPage::fromArray([], MediaType::Tv);

        $this->assertTrue($page->items->isEmpty());
        $this->assertSame(1, $page->page);
        $this->assertSame(0, $page->totalResults);
        $this->assertSame(0, $page->totalPages);
    }
}
