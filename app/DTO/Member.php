<?php

namespace App\DTO;

use App\Support\ImageHelper;

/**
 * A single credited person on a movie or series — cast or crew.
 *
 * Cast (actors) and crew (directors, writers, producers…) carry the same information for our
 * purposes: a name, a headshot, and a "role" describing their involvement. The only thing that
 * differs is where that role comes from in TMDB's payload — the character an actor played versus the
 * job a crew member did — so both are modelled by this one type and told apart only by which named
 * constructor built them ({@see self::fromCast()} vs {@see self::fromCrew()}).
 *
 * Because the shape is identical, a Member from either source renders through the same
 * <x-person-card> component. TMDB may have no headshot for a given person, in which case
 * {@see self::profileUrl()} returns null and the UI falls back to a placeholder.
 */
final class Member
{
    public function __construct(
        /** TMDB person id, so a card can link to this person's own page. */
        public readonly int $id,
        public readonly string $name,
        /**
         * How this person is credited: the character played (cast) or the job done (crew),
         * or '' when TMDB provides neither.
         */
        public readonly string $role,
        /** Raw TMDB profile (headshot) path, or null when the person has no photo. */
        public readonly ?string $profilePath,
    ) {}

    /**
     * Build a cast member from a single TMDB credits "cast" entry (role = the character played).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromCast(array $data): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            name: $data['name'] ?? '',
            role: $data['character'] ?? '',
            profilePath: $data['profile_path'] ?? null,
        );
    }

    /**
     * Build a crew member from a single TMDB credits "crew" entry (role = the job done).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromCrew(array $data): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            name: $data['name'] ?? '',
            role: $data['job'] ?? '',
            profilePath: $data['profile_path'] ?? null,
        );
    }

    /**
     * Path to this person's own page.
     */
    public function personUrl(): string
    {
        return "/person/{$this->id}";
    }

    /**
     * Absolute headshot URL, or null when the person has no photo.
     */
    public function profileUrl(string $size = 'w185'): ?string
    {
        return ImageHelper::url($this->profilePath, $size);
    }
}
