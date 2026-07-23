<?php

namespace App\DTO;

use App\Enums\MediaType;

/**
 * A TMDB genre (e.g. Action, Comedy) for a given media type.
 *
 * Genre ids differ between movies and series — "Action" is 28 for movies but does not exist as a
 * TV genre at all (TMDB offers "Action & Adventure" instead) — so each genre carries its media type.
 */
final class Genre
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly MediaType $mediaType,
    ) {}

    /**
     * Build a genre from a single TMDB "genres" list entry.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, MediaType $mediaType): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            name: $data['name'] ?? '',
            mediaType: $mediaType,
        );
    }
}
