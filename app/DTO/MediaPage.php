<?php

namespace App\DTO;

use App\Enums\MediaType;
use Illuminate\Support\Collection;

/**
 * One page of paginated results from a TMDB discover/list endpoint.
 *
 * Carries both the visible titles and the paging metadata, so the same object powers the small
 * frontpage genre row (show the first few of {@see self::$items}) and the full genre page
 * (render every item plus pagination based on {@see self::$totalResults} / {@see self::$totalPages}).
 */
final class MediaPage
{
    /**
     * @param  Collection<int, MediaSummary>  $items  The titles on this page.
     * @param  int  $page  The current page number (1-based).
     * @param  int  $totalResults  Total titles across all pages — the genre's "total count".
     * @param  int  $totalPages  Total number of pages available.
     */
    public function __construct(
        public readonly Collection $items,
        public readonly int $page,
        public readonly int $totalResults,
        public readonly int $totalPages,
    ) {}

    /**
     * Build a page from a raw TMDB discover/list response body.
     *
     * @param  array<string, mixed>  $data  Decoded TMDB response (page, results, total_*).
     */
    public static function fromArray(array $data, MediaType $mediaType): self
    {
        $items = collect($data['results'] ?? [])
            ->map(fn (array $row) => MediaSummary::fromArray($row, $mediaType))
            ->values();

        return new self(
            items: $items,
            page: (int) ($data['page'] ?? 1),
            totalResults: (int) ($data['total_results'] ?? 0),
            totalPages: (int) ($data['total_pages'] ?? 0),
        );
    }
}
