<?php

namespace App\DTO;

use App\Support\ImageHelper;
use Illuminate\Support\Collection;

/**
 * A person as they appear in a search suggestion or as a filter chip — name, face, and the titles
 * that identify them.
 *
 * Deliberately smaller than {@see PersonDetail}: search only ever needs enough to tell two people
 * apart and to label a chip, and a suggestion list of eight would otherwise pull eight full
 * filmographies. TMDB's /search/person supplies exactly this shape, including a short "known_for"
 * list, in one request.
 */
final class PersonSummary
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        /** Raw TMDB profile (headshot) path, or null when the person has no photo. */
        public readonly ?string $profilePath,
        /** TMDB's guess at what they are best known for ("Acting", "Directing"…), or null. */
        public readonly ?string $knownForDepartment,
        /**
         * Titles that identify them, most recognisable first, as plain display strings.
         *
         * Strings rather than {@see MediaSummary} objects because nothing links them: they are the
         * disambiguator under a name in a dropdown, so that picking "Chris Evans" gets the Captain
         * America one and not the television presenter.
         *
         * @var Collection<int, string>
         */
        public readonly Collection $knownFor,
    ) {}

    /**
     * Build a person from one entry of a TMDB /search/person "results" array.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, string> $knownFor */
        $knownFor = [];

        foreach ($data['known_for'] ?? [] as $credit) {
            // Movies carry "title", series carry "name"; a credit with neither identifies nobody.
            $title = (string) ($credit['title'] ?? $credit['name'] ?? '');

            if ($title !== '') {
                $knownFor[] = $title;
            }
        }

        return new self(
            id: (int) ($data['id'] ?? 0),
            name: $data['name'] ?? '',
            profilePath: $data['profile_path'] ?? null,
            knownForDepartment: $data['known_for_department'] ?? null,
            knownFor: collect($knownFor),
        );
    }

    /**
     * Reduce an already-loaded full person to this shape.
     *
     * Used for chips restored from the URL: their ids arrive with no names attached, and the full
     * person endpoint is already cached for anyone who has opened that person's page, so this
     * reuses that payload rather than issuing a second lookup against a different endpoint.
     */
    public static function fromDetail(PersonDetail $person): self
    {
        return new self(
            id: $person->id,
            name: $person->name,
            profilePath: $person->profilePath,
            knownForDepartment: $person->knownForDepartment,
            knownFor: $person->knownFor->map(fn (array $credit) => $credit['summary']->title)->values(),
        );
    }

    /**
     * The titles they are known for as one line: "Inception · Interstellar · Dunkirk".
     *
     * Empty string when TMDB lists none, which the UI treats as "no second line" rather than
     * printing an empty one.
     */
    public function knownForLabel(int $limit = 3): string
    {
        return $this->knownFor->take($limit)->implode(' · ');
    }

    /**
     * Absolute headshot URL, or null when the person has no photo.
     */
    public function profileUrl(string $size = 'w185'): ?string
    {
        return ImageHelper::url($this->profilePath, $size);
    }

    /**
     * Path to this person's own page.
     */
    public function personUrl(): string
    {
        return "/person/{$this->id}";
    }
}
