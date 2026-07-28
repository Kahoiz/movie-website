<?php

namespace App\DTO;

use App\Enums\MediaType;
use App\Support\ImageHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A cast or crew member's own page: who they are, and everything they are credited on.
 *
 * Built from TMDB's /person/{id} with combined_credits appended, which returns their movie and TV
 * credits in one payload split into "cast" (parts they played) and "crew" (jobs they did).
 */
final class PersonDetail
{
    /**
     * TMDB TV genres that aren't really filmography.
     *
     * Actors accumulate dozens of one-off appearances on late-night shows, morning television and
     * awards broadcasts, credited as themselves. They swamp the actual roles, so they are dropped.
     * These ids are TV-only, so no movie credit can match them.
     *
     * Note a credit is dropped if it carries *any* of these — TMDB also tags late-night shows
     * Comedy, so matching only on an exact genre set would let them all through.
     */
    private const NON_FILMOGRAPHY_GENRES = [
        10767, // Talk
        10763, // News
        10764, // Reality
    ];

    /**
     * @param  Collection<int, array{summary: MediaSummary, role: string}>  $acting  Parts they played.
     * @param  Collection<int, array{summary: MediaSummary, role: string}>  $crew  Jobs they did.
     * @param  Collection<int, array{summary: MediaSummary, role: string}>  $cameos  Guest spots and appearances as themselves.
     * @param  Collection<int, array{summary: MediaSummary, role: string}>  $knownFor  The few titles that identify them, for the hero.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $profilePath,
        /** TMDB's guess at what they are best known for ("Acting", "Directing"…), or null. */
        public readonly ?string $knownForDepartment,
        public readonly ?Carbon $birthday,
        public readonly ?Carbon $deathday,
        /** Free-text birthplace, e.g. "Shawnee, Oklahoma, USA". Null when TMDB has none. */
        public readonly ?string $placeOfBirth,
        public readonly Collection $acting,
        public readonly Collection $crew,
        public readonly Collection $cameos,
        public readonly Collection $knownFor,
        /** Year of their earliest dated credit, or null when nothing they are on carries a date. */
        public readonly ?int $firstCreditYear,
        public readonly ?int $lastCreditYear,
        /** Backdrop borrowed from their best-known credit — the person endpoint has none of its own. */
        public readonly ?string $backdropPath,
    ) {}

    /**
     * Build a person from a raw TMDB /person response with combined_credits appended.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $cast = self::filtered($data['combined_credits']['cast'] ?? []);
        $crew = self::filtered($data['combined_credits']['crew'] ?? []);

        // Cast credits split two ways: parts they actually played, and walk-ons. Crew credits never
        // split — directing a single episode is still a job.
        // ->all() so this destructures a real array: partition() hands back a Collection, which only
        // works here via ArrayAccess and reads as a mistake.
        [$cameos, $roles] = $cast->partition(fn (array $credit) => self::isCameo($credit))->all();

        $birthday = self::date($data['birthday'] ?? null);
        $years = self::creditYears($cast->merge($crew), $birthday?->year);

        return new self(
            id: (int) ($data['id'] ?? 0),
            name: $data['name'] ?? '',
            profilePath: $data['profile_path'] ?? null,
            knownForDepartment: $data['known_for_department'] ?? null,
            birthday: $birthday,
            deathday: self::date($data['deathday'] ?? null),
            placeOfBirth: $data['place_of_birth'] ?? null,
            acting: self::toCredits($roles, 'character'),
            crew: self::toCredits($crew, 'job'),
            cameos: self::toCredits($cameos, 'character'),
            knownFor: self::knownForFrom(
                // Same preference as the backdrop: a director is identified by what they directed,
                // not by a bit part. Cameos are last and only ever fill a gap.
                ($data['known_for_department'] ?? null) === 'Acting'
                    ? [[$roles, 'character'], [$crew, 'job'], [$cameos, 'character']]
                    : [[$crew, 'job'], [$roles, 'character'], [$cameos, 'character']],
            ),
            firstCreditYear: $years[0],
            lastCreditYear: $years[1],
            backdropPath: self::backdropFrom(
                // Whichever they are actually known for leads: a director with a few bit-part
                // acting credits should be headed by something they directed.
                ($data['known_for_department'] ?? null) === 'Acting'
                    ? [$roles, $crew, $cameos]
                    : [$crew, $roles, $cameos],
            ),
        );
    }

    /**
     * Absolute backdrop URL borrowed from their best-known credit, or null when none has one.
     */
    public function backdropUrl(string $size = 'w1280'): ?string
    {
        return ImageHelper::url($this->backdropPath, $size);
    }

    /**
     * The filmography as ordered sections, leading with the work they are actually known for.
     *
     * The first section that has anything in it is the primary one and gets the page's full-size
     * treatment; the rest are rendered smaller. Picked by content rather than by position so a
     * director with no acting credits at all doesn't end up with every section demoted.
     *
     * @return Collection<int, array{title: string, key: string, credits: Collection<int, array{summary: MediaSummary, role: string}>, primary: bool}>
     */
    public function filmography(): Collection
    {
        $acting = ['title' => 'Acting', 'key' => 'acting', 'credits' => $this->acting];
        $crew = ['title' => 'Crew', 'key' => 'crew', 'credits' => $this->crew];

        $sections = collect($this->knownForDepartment === 'Acting' ? [$acting, $crew] : [$crew, $acting])
            // Cameos are always last and never lead: they are the noise bucket, and a page headed by
            // walk-ons misrepresents the person.
            ->push(['title' => 'Cameos & guest spots', 'key' => 'cameo', 'credits' => $this->cameos]);

        $primaryKey = $sections->first(fn (array $section) => $section['credits']->isNotEmpty())['key'] ?? null;

        return $sections
            ->map(fn (array $section) => [...$section, 'primary' => $section['key'] === $primaryKey])
            ->values();
    }

    /**
     * The span of their career as a display string: "1987–2025", or just "2020" for a single year.
     *
     * Null when nothing they are credited on carries a date, which happens for very obscure people.
     */
    public function activeYears(): ?string
    {
        if ($this->firstCreditYear === null || $this->lastCreditYear === null) {
            return null;
        }

        return $this->firstCreditYear === $this->lastCreditYear
            ? (string) $this->firstCreditYear
            : "{$this->firstCreditYear}–{$this->lastCreditYear}";
    }

    /**
     * Absolute headshot URL, or null when the person has no photo.
     */
    public function profileUrl(string $size = 'w342'): ?string
    {
        return ImageHelper::url($this->profilePath, $size);
    }

    /**
     * How old they are — or were, if they have died.
     *
     * Counting to today for someone who has died would quietly keep ageing them, so the death date
     * ends the count when there is one.
     */
    public function age(): ?int
    {
        if ($this->birthday === null) {
            return null;
        }

        return (int) $this->birthday->diffInYears($this->deathday ?? Carbon::now());
    }

    public function isDeceased(): bool
    {
        return $this->deathday !== null;
    }

    /**
     * The country they were born in, taken off the end of the free-text birthplace.
     *
     * TMDB has no nationality field, and this is the closest it offers — note it is where they were
     * born, which is not always the same thing.
     */
    public function birthCountry(): ?string
    {
        if ($this->placeOfBirth === null || trim($this->placeOfBirth) === '') {
            return null;
        }

        $parts = array_filter(array_map('trim', explode(',', $this->placeOfBirth)));

        return $parts === [] ? null : (string) end($parts);
    }

    /**
     * Drop the credits that aren't filmography at all.
     *
     * @param  array<int, array<string, mixed>>  $credits
     * @return Collection<int, array<string, mixed>>
     */
    private static function filtered(array $credits): Collection
    {
        return collect($credits)->reject(fn (array $credit) => array_intersect(
            $credit['genre_ids'] ?? [],
            self::NON_FILMOGRAPHY_GENRES,
        ) !== []);
    }

    /**
     * The backdrop of the most popular credit that has one, trying each set in turn.
     *
     * TMDB's /person endpoint carries no backdrop of its own — only a headshot — so the page borrows
     * one from their work. Picked from the *already filtered* credits: by raw popularity the
     * late-night appearances win, and every actor's page would be headed by a chat-show set.
     *
     * @param  array<int, Collection<int, array<string, mixed>>>  $sets  Tried in order of preference.
     */
    private static function backdropFrom(array $sets): ?string
    {
        foreach ($sets as $set) {
            $credit = $set
                ->sortByDesc(fn (array $credit) => (float) ($credit['popularity'] ?? 0))
                ->first(fn (array $credit) => ! empty($credit['backdrop_path']));

            if ($credit !== null) {
                return (string) $credit['backdrop_path'];
            }
        }

        return null;
    }

    /**
     * The earliest and latest year across a set of credits, as [first, last].
     *
     * Movies date from release_date and series from first_air_date; anything undated is ignored
     * rather than treated as year zero.
     *
     * Credits dated before the person was born are dropped: compilations and archive-footage
     * documentaries are dated to the material they reuse, so without this Brad Pitt (born 1963)
     * reads "Active 1953–2027" — a career that started a decade before he existed.
     *
     * @param  Collection<int, array<string, mixed>>  $credits
     * @param  int|null  $birthYear  Null when TMDB has no birthday, in which case nothing is dropped.
     * @return array{0: int|null, 1: int|null}
     */
    private static function creditYears(Collection $credits, ?int $birthYear = null): array
    {
        $years = $credits
            ->map(fn (array $credit) => substr((string) ($credit['release_date'] ?? $credit['first_air_date'] ?? ''), 0, 4))
            ->filter(fn (string $year) => $year !== '')
            ->map(fn (string $year) => (int) $year)
            ->filter(fn (int $year) => $year > 0 && ($birthYear === null || $year >= $birthYear));

        return $years->isEmpty() ? [null, null] : [(int) $years->min(), (int) $years->max()];
    }

    /**
     * Whether a cast credit is a walk-on rather than a part.
     *
     * Judged only from what the credit itself carries — TMDB's authoritative show `type` field lives
     * on /tv/{id}, and reaching it would mean one request per credit.
     *
     * @param  array<string, mixed>  $credit
     */
    private static function isCameo(array $credit): bool
    {
        // A single episode of a series is a guest spot. Absent data is unknown, not evidence, so
        // the key has to actually be there.
        if (($credit['media_type'] ?? '') === 'tv'
            && isset($credit['episode_count'])
            && (int) $credit['episode_count'] <= 1) {
            return true;
        }

        $character = trim((string) ($credit['character'] ?? ''));

        // Films carry no episode count, but TMDB spells uncredited walk-ons out in the character.
        if (stripos($character, '(uncredited)') !== false) {
            return true;
        }

        // Appearing as themselves: documentaries, specials, archive footage.
        return in_array(mb_strtolower($character), ['self', 'himself', 'herself', 'themselves'], true);
    }

    /**
     * Turn a block of TMDB credits into cards, most popular first.
     *
     * TMDB lists a title once per job, so someone who wrote and directed a film appears twice —
     * deduplicated on media type *and* id, because ids are only unique within a type.
     *
     * @param  Collection<int, array<string, mixed>>  $credits
     * @param  string  $roleKey  Where the role lives: "character" for cast, "job" for crew.
     * @return Collection<int, array{summary: MediaSummary, role: string}>
     */
    private static function toCredits(Collection $credits, string $roleKey): Collection
    {
        return $credits
            ->sortByDesc(fn (array $credit) => (float) ($credit['popularity'] ?? 0))
            ->map(fn (array $credit) => self::toCredit($credit, $roleKey))
            ->filter()
            ->unique(fn (array $credit) => $credit['summary']->mediaType->value.':'.$credit['summary']->id)
            ->values();
    }

    /**
     * How far down the billing a cast credit can be and still count as one of their defining roles.
     *
     * Leads sit at 0–1 and a large ensemble can bill a real part around 8, so this sits just past
     * that. Brad Pitt's one-second turn in Deadpool 2 is billed 20th.
     */
    private const KNOWN_FOR_MAX_BILLING = 10;

    /**
     * The few titles to show beside their photo — the ones that make a visitor say "oh, them".
     *
     * Two signals, because neither is sufficient alone and both describe the *title* rather than the
     * part played in it:
     *
     * - Billing position decides what qualifies. It is the only thing in combined_credits that says
     *   how big the part was, and without it a walk-on in a blockbuster ranks above a lead role.
     * - Vote count then orders what's left. Deliberately not popularity, which the filmography below
     *   uses: popularity is attention right now, so a four-episode stint on a long-running soap
     *   outranked Fight Club. Vote count is how many people have seen a title across its whole life,
     *   which is much closer to what "best known for" means.
     *
     * Crew credits carry no billing, so they are only ever ordered, never filtered — a producer is
     * not billed at all, and dropping them would empty a director's hero.
     *
     * Only credits with a poster qualify — a row of emoji fallbacks recognises nobody.
     *
     * @param  array<int, array{0: Collection<int, array<string, mixed>>, 1: string}>  $sets  [credits, role key] in order of preference.
     * @return Collection<int, array{summary: MediaSummary, role: string}>
     */
    private static function knownForFrom(array $sets, int $limit = 6): Collection
    {
        return collect($sets)
            ->flatMap(fn (array $set) => $set[0]
                ->filter(fn (array $credit) => ! empty($credit['poster_path']))
                ->filter(fn (array $credit) => ! isset($credit['order'])
                    || (int) $credit['order'] <= self::KNOWN_FOR_MAX_BILLING)
                ->sortByDesc(fn (array $credit) => (int) ($credit['vote_count'] ?? 0))
                ->map(fn (array $credit) => self::toCredit($credit, $set[1]))
                ->filter()
                ->values())
            ->unique(fn (array $credit) => $credit['summary']->mediaType->value.':'.$credit['summary']->id)
            ->take($limit)
            ->values();
    }

    /**
     * One TMDB credit row as a card, or null when it isn't a media type this site can link to.
     *
     * @param  array<string, mixed>  $credit
     * @param  string  $roleKey  Where the role lives: "character" for cast, "job" for crew.
     * @return array{summary: MediaSummary, role: string}|null
     */
    private static function toCredit(array $credit, string $roleKey): ?array
    {
        // Combined credits mix movies and series, so each row carries its own media type.
        $mediaType = MediaType::tryFrom($credit['media_type'] ?? '');

        return $mediaType === null ? null : [
            'summary' => MediaSummary::fromArray($credit, $mediaType),
            'role' => (string) ($credit[$roleKey] ?? ''),
        ];
    }

    /**
     * Parse a TMDB date, tolerating the empty strings it sometimes sends instead of null.
     */
    private static function date(?string $date): ?Carbon
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        return Carbon::parse($date);
    }
}
