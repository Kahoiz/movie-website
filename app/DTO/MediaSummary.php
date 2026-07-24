<?php

namespace App\DTO;

use App\Enums\MediaType;
use App\Support\ImageHelper;

/**
 * A lightweight "card" representation of a movie or series, as shown in genre rows and lists.
 *
 * Movies and series share this shape so the UI can render either the same way. TMDB exposes the
 * display name as "title" for movies and "name" for series, which is normalised here.
 */
final class MediaSummary
{
    public function __construct(
        public readonly int $id,
        public readonly MediaType $mediaType,
        public readonly string $title,
        /** Raw TMDB poster path (e.g. "/abc.jpg"), or null when the title has no poster. */
        public readonly ?string $posterPath,
    ) {}

    /**
     * Build a summary from a single TMDB result row.
     *
     * @param  array<string, mixed>  $data  One entry from a discover/list "results" array.
     * @param  MediaType  $mediaType  TMDB omits this on type-specific endpoints, so it is passed in.
     */
    public static function fromArray(array $data, MediaType $mediaType): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            mediaType: $mediaType,
            title: $data['title'] ?? $data['name'] ?? '',
            posterPath: $data['poster_path'] ?? null,
        );
    }

    /**
     * Absolute poster URL, or null when the title has no cover image.
     */
    public function posterUrl(string $size = 'w500'): ?string
    {
        return ImageHelper::url($this->posterPath, $size);
    }

    /**
     * Path to this title's detail page (series live under /series, movies under /movie).
     */
    public function detailUrl(): string
    {
        return "/{$this->mediaType->routeSegment()}/{$this->id}";
    }
}
