<?php

namespace App\DTO;

use App\Enums\MediaType;
use App\Support\ImageHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The full detail view of a single movie or series, as shown on its detail page.
 *
 * Built from a TMDB detail response with credits, videos and recommendations appended
 * (append_to_response=credits,videos,recommendations). Movies and series expose slightly different fields — title vs
 * name, release_date vs first_air_date, crew "Director" vs top-level created_by — which is
 * normalised here so the view can render either the same way.
 */
final class MediaDetail
{
    /**
     * The crew jobs worth surfacing, in the order they should appear. Anything else (gaffers, sound,
     * etc.) is dropped, and when a person holds several of these their highest-priority job wins.
     */
    private const KEY_CREW_JOBS = [
        'Director',
        'Screenplay',
        'Writer',
        'Story',
        'Producer',
        'Executive Producer',
        'Director of Photography',
        'Editor',
        'Original Music Composer',
    ];

    /**
     * How many people to show per crew job.
     *
     * Series credits rarely carry a Director or Writer at the top level, so the list falls straight
     * through to producers: Game of Thrones filled the whole carousel with nine of them. Capping per
     * job keeps the variety that makes the row worth looking at.
     */
    private const MAX_PER_CREW_JOB = 2;

    /**
     * @param  Collection<int, string>  $genres  Genre names (e.g. "Action", "Drama").
     * @param  Collection<int, Member>  $crew  Key crew (director, writers, producers…).
     * @param  Collection<int, Member>  $cast  The full billed cast.
     * @param  Collection<int, string>  $directors  Director names (movies) or creator names (series).
     * @param  string|null  $trailerKey  YouTube key of the trailer, or null when none is available.
     * @param  Collection<int, MediaSummary>  $recommendations  What to watch next.
     */
    public function __construct(
        public readonly int $id,
        public readonly MediaType $mediaType,
        public readonly string $title,
        public readonly string $overview,
        /** Release year (movie release date / series first air date), or null when unknown. */
        public readonly ?int $year,
        /** TMDB user score out of 10 (0.0 when the title has no votes yet). */
        public readonly float $voteAverage,
        public readonly ?string $posterPath,
        public readonly ?string $backdropPath,
        public readonly Collection $genres,
        public readonly Collection $crew,
        public readonly Collection $cast,
        public readonly Collection $directors,
        public readonly ?string $trailerKey,
        /** ISO 639-1 code of the language it was made in ("en", "ja"), or null when TMDB has none. */
        public readonly ?string $originalLanguage,
        /**
         * Raw TMDB production status. The vocabulary differs by media type: movies use
         * Released / Post Production / In Production / Planned, series use Returning Series /
         * Ended / Canceled. {@see self::statusLabel()} turns either into something readable.
         */
        public readonly ?string $status,
        /**
         * Release date (movies) or first air date (series), or null when TMDB has none.
         *
         * Kept alongside {@see self::$year} because the full date is what actually settles whether
         * a title is out — see {@see self::isReleased()}.
         */
        public readonly ?Carbon $releaseDate,
        /** Movie length in minutes. Null for series, and for movies TMDB has no runtime for. */
        public readonly ?int $runtime,
        /** Series only: how many seasons and episodes exist. Null for movies. */
        public readonly ?int $numberOfSeasons,
        public readonly ?int $numberOfEpisodes,
        /** Titles TMDB suggests for someone who liked this one. Possibly empty. */
        public readonly Collection $recommendations,
    ) {}

    /**
     * Build a detail object from a raw TMDB detail response (with credits + videos appended).
     *
     * @param  array<string, mixed>  $data  Decoded TMDB response for a movie or tv title.
     */
    public static function fromArray(array $data, MediaType $mediaType): self
    {
        $isSeries = $mediaType === MediaType::Tv;

        return new self(
            id: (int) ($data['id'] ?? 0),
            mediaType: $mediaType,
            title: $data['title'] ?? $data['name'] ?? '',
            overview: $data['overview'] ?? '',
            year: self::yearFromDate($data[$isSeries ? 'first_air_date' : 'release_date'] ?? null),
            voteAverage: (float) ($data['vote_average'] ?? 0),
            posterPath: $data['poster_path'] ?? null,
            backdropPath: $data['backdrop_path'] ?? null,
            genres: collect($data['genres'] ?? [])
                ->map(fn (array $genre) => $genre['name'] ?? '')
                ->filter()
                ->values(),
            crew: self::crewFrom($data['credits']['crew'] ?? []),
            cast: collect($data['credits']['cast'] ?? [])
                ->map(fn (array $member) => Member::fromCast($member))
                ->values(),
            directors: self::directorsFrom($data, $isSeries),
            trailerKey: self::trailerKeyFrom($data['videos']['results'] ?? []),
            originalLanguage: $data['original_language'] ?? null,
            status: $data['status'] ?? null,
            releaseDate: self::dateFrom($data[$isSeries ? 'first_air_date' : 'release_date'] ?? null),
            runtime: $isSeries ? null : self::positiveInt($data['runtime'] ?? null),
            numberOfSeasons: $isSeries ? self::positiveInt($data['number_of_seasons'] ?? null) : null,
            numberOfEpisodes: $isSeries ? self::positiveInt($data['number_of_episodes'] ?? null) : null,
            recommendations: collect($data['recommendations']['results'] ?? [])
                ->map(fn (array $item) => MediaSummary::fromArray(
                    $item,
                    // Recommendations for a movie are movies and for a series are series, but the
                    // rows sometimes carry their own type — trust that when it is there.
                    MediaType::tryFrom($item['media_type'] ?? '') ?? $mediaType,
                ))
                // A "More like this" row of emoji placeholders sells nothing.
                ->filter(fn (MediaSummary $item) => $item->posterUrl() !== null)
                ->values(),
        );
    }

    /**
     * How long the thing is, as short display facts.
     *
     * A movie is one fact ("2h 19m"); a series is two, because "8 seasons" and "73 episodes" answer
     * different questions — how big a commitment, and how much is there. TMDB leaves these out often
     * enough that every one of them has to be optional.
     *
     * @return Collection<int, string>
     */
    public function lengthFacts(): Collection
    {
        /** @var array<int, string|null> $facts */
        $facts = $this->mediaType === MediaType::Tv
            ? [
                $this->numberOfSeasons === null ? null : $this->numberOfSeasons.' '.Str::plural('season', $this->numberOfSeasons),
                $this->numberOfEpisodes === null ? null : $this->numberOfEpisodes.' '.Str::plural('episode', $this->numberOfEpisodes),
            ]
            : [$this->runtime === null ? null : self::runtimeLabel($this->runtime)];

        /** @var Collection<int, string> */
        return collect(array_values(array_filter($facts)));
    }

    /**
     * Whether the production status is worth the space it takes.
     *
     * "Released" on a film from 1999 tells a visitor nothing they can't see from the year beside the
     * title. A series' status still carries information once it is out — whether it is still running,
     * has finished, or was cancelled — so that always shows.
     */
    public function showsStatus(): bool
    {
        return $this->statusLabel() !== null
            && ($this->mediaType === MediaType::Tv || ! $this->isReleased());
    }

    /**
     * Minutes as "2h 19m", dropping either half when it is zero.
     */
    private static function runtimeLabel(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => "{$rest}m",
            $rest === 0 => "{$hours}h",
            default => "{$hours}h {$rest}m",
        };
    }

    /**
     * TMDB sends 0 and null interchangeably for "no value", and a runtime of zero is not a fact.
     */
    private static function positiveInt(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * Whether the title is actually out yet.
     *
     * The date wins over TMDB's `status`, which is not maintained reliably for upcoming titles —
     * Spider-Man: Brand New Day was published as "Released" with a release date a year away. With
     * no date to check against there is nothing to contradict, so the status is trusted.
     */
    public function isReleased(): bool
    {
        if ($this->releaseDate === null) {
            return ! in_array($this->status, ['Post Production', 'In Production', 'Planned', 'Rumored'], true);
        }

        return ! $this->releaseDate->isFuture();
    }

    /**
     * The original language as a word rather than an ISO code ("ja" → "Japanese").
     *
     * TMDB occasionally uses codes outside the standard, which intl can't resolve and hands back
     * unchanged — in that case the uppercased code is shown, since something beats nothing.
     */
    public function languageName(): ?string
    {
        if ($this->originalLanguage === null || $this->originalLanguage === '') {
            return null;
        }

        // intl returns false on failure, and hands the code straight back when it can't resolve it.
        $name = \Locale::getDisplayLanguage($this->originalLanguage, 'en');

        return $name === false || strcasecmp($name, $this->originalLanguage) === 0
            ? strtoupper($this->originalLanguage)
            : $name;
    }

    /**
     * The production status in readable words, or null when TMDB gives none.
     *
     * Only the awkward values are rewritten — anything unmapped passes through untouched, so a
     * status TMDB adds later still shows rather than silently disappearing.
     */
    public function statusLabel(): ?string
    {
        // A date in the future settles it, whatever TMDB's status claims.
        if ($this->releaseDate !== null && $this->releaseDate->isFuture()) {
            return 'Coming soon';
        }

        if ($this->status === null || $this->status === '') {
            return null;
        }

        return match ($this->status) {
            'Post Production' => 'Coming soon',
            'In Production' => 'In production',
            'Returning Series' => 'Returning series',
            'Canceled' => 'Cancelled',
            default => $this->status,
        };
    }

    /**
     * Reduce this detail to the card shape used by the poster grids.
     *
     * The wishlist stores only a TMDB reference, so its rows are resolved through the detail
     * endpoint — this hands the result back in the same shape every other grid renders.
     */
    public function toSummary(): MediaSummary
    {
        return new MediaSummary(
            id: $this->id,
            mediaType: $this->mediaType,
            title: $this->title,
            posterPath: $this->posterPath,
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
     * Absolute backdrop URL, or null when the title has no backdrop.
     */
    public function backdropUrl(string $size = 'w1280'): ?string
    {
        return ImageHelper::url($this->backdropPath, $size);
    }

    /**
     * Whether the title has a meaningful user score (TMDB reports 0 for titles with no votes yet).
     */
    public function hasScore(): bool
    {
        return $this->voteAverage > 0;
    }

    /**
     * The user score rounded to one decimal for display (e.g. "8.4").
     */
    public function scoreLabel(): string
    {
        return number_format($this->voteAverage, 1);
    }

    /**
     * YouTube watch URL for the trailer, or null when no trailer is available.
     */
    public function trailerUrl(): ?string
    {
        return $this->trailerKey === null ? null : "https://www.youtube.com/watch?v={$this->trailerKey}";
    }

    /**
     * YouTube embed URL for the trailer (for an <iframe> player), or null when none is available.
     *
     * Uses the privacy-enhanced youtube-nocookie.com host so the embed doesn't set tracking cookies
     * until the visitor actually plays the video.
     */
    public function trailerEmbedUrl(): ?string
    {
        return $this->trailerKey === null ? null : "https://www.youtube-nocookie.com/embed/{$this->trailerKey}";
    }

    /**
     * Label for the {@see self::$directors} list: series are made by creators, movies by directors.
     */
    public function directorsLabel(): string
    {
        // Series are made by creators, movies by directors.
        $noun = $this->mediaType === MediaType::Tv ? 'Creator' : 'Director';

        return $this->directors->count() === 1 ? $noun : $noun.'s';
    }

    /**
     * Pull the four-digit year out of a TMDB date string ("YYYY-MM-DD"), or null when absent/invalid.
     */
    /**
     * Parse a TMDB date, tolerating the empty strings it sends instead of null.
     */
    private static function dateFrom(?string $date): ?Carbon
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        return Carbon::parse($date);
    }

    private static function yearFromDate(?string $date): ?int
    {
        if ($date === null || strlen($date) < 4) {
            return null;
        }

        $year = (int) substr($date, 0, 4);

        return $year > 0 ? $year : null;
    }

    /**
     * The people credited as directing/creating the title.
     *
     * Series list their showrunners under a top-level created_by; movies name their director(s) in
     * the crew (job "Director").
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, string>
     */
    private static function directorsFrom(array $data, bool $isSeries): Collection
    {
        if ($isSeries) {
            return collect($data['created_by'] ?? [])
                ->map(fn (array $creator) => $creator['name'] ?? '')
                ->filter()
                ->unique()
                ->values();
        }

        return collect($data['credits']['crew'] ?? [])
            ->filter(fn (array $member) => ($member['job'] ?? '') === 'Director')
            ->map(fn (array $member) => $member['name'] ?? '')
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * The key crew members, ordered by job importance and capped for display.
     *
     * TMDB's crew list is long and noisy, so it is narrowed to {@see self::KEY_CREW_JOBS}, sorted by
     * that priority, then de-duplicated by person (someone credited as both Director and Writer is
     * kept once, under their highest-priority job).
     *
     * @param  array<int, array<string, mixed>>  $crew
     * @return Collection<int, Member>
     */
    private static function crewFrom(array $crew): Collection
    {
        return collect($crew)
            ->filter(fn (array $member) => in_array($member['job'] ?? '', self::KEY_CREW_JOBS, true))
            ->sortBy(fn (array $member) => array_search($member['job'], self::KEY_CREW_JOBS, true))
            ->unique(fn (array $member) => $member['name'] ?? '')
            // Grouping preserves the order each job first appeared, and the sort above put those in
            // priority order, so flattening returns the same sequence with each job trimmed.
            // The filter above guarantees a job, so there is nothing to fall back to here.
            ->groupBy(fn (array $member) => (string) $member['job'])
            ->map(fn (Collection $members) => $members->take(self::MAX_PER_CREW_JOB))
            ->flatten(1)
            ->map(fn (array $member) => Member::fromCrew($member))
            ->values();
    }

    /**
     * Pick the best YouTube trailer key from a TMDB videos list, or null when there is none.
     *
     * Prefers an official YouTube "Trailer"; falls back to any YouTube "Trailer", then any YouTube
     * video, so titles with only a teaser or clip still get a playable link.
     *
     * @param  array<int, array<string, mixed>>  $videos
     */
    private static function trailerKeyFrom(array $videos): ?string
    {
        $youtube = collect($videos)
            ->filter(fn (array $video) => ($video['site'] ?? '') === 'YouTube' && ! empty($video['key']));

        $trailer = $youtube->firstWhere('type', 'Trailer') ?? $youtube->first();

        return $trailer['key'] ?? null;
    }
}
