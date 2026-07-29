<?php

namespace App\Support;

use App\DTO\MediaSummary;
use App\Enums\MediaType;
use Illuminate\Support\Carbon;

/**
 * One assembled search: everything the visitor has narrowed by, normalised and validated.
 *
 * This is the boundary between the UI's loose state — strings out of a URL, ids out of chips — and
 * TMDB's discover endpoint. It has three jobs, and no others:
 *
 * 1. Clamp whatever arrives into something sane ({@see self::fromState()}), because every field is
 *    reachable by hand-editing the query string.
 * 2. Translate itself into TMDB discover parameters ({@see self::discoverParams()}), which differ
 *    between movies and series in ways the UI should never have to know about.
 * 3. Judge a single result against itself ({@see self::matches()}), for the one case where the
 *    filters cannot be sent to TMDB and have to be applied to what came back — series narrowed by
 *    an actor, which TMDB's TV discover has no parameter for.
 *
 * Note there is deliberately no free-text title field. This search narrows a catalogue by what
 * titles *are*; looking one up by name is a different job, and mixing the two would mean carrying
 * TMDB's second, almost filter-less search endpoint and every seam between them.
 *
 * Running a query is not one of these jobs — that is {@see TitleSearch}.
 */
final class SearchQuery
{
    /** TMDB's discover endpoint is capped at 500 pages. */
    public const MAX_PAGES = 500;

    /**
     * How many ratings a title needs before a rating filter will consider it.
     *
     * Without this, "8.0 and above" is dominated by titles a handful of people have rated 10/10 —
     * technically the highest rated things in the catalogue, and useless as a recommendation.
     */
    private const MIN_VOTES_FOR_RATING = 100;

    /** The earliest year offered in the release-year controls. TMDB's catalogue thins out below it. */
    public const EARLIEST_YEAR = 1900;

    /**
     * Sort orders offered to the visitor, as UI key => TMDB `sort_by` value per media type.
     *
     * Movies and series use different field names for the same idea — a movie has a title and a
     * release date, a series has a name and a first-air date — so the option a visitor picked has
     * to survive switching between the two.
     *
     * @var array<string, array{label: string, movie: string, tv: string}>
     */
    public const SORTS = [
        'popular' => ['label' => 'Most popular', 'movie' => 'popularity.desc', 'tv' => 'popularity.desc'],
        'rating' => ['label' => 'Highest rated', 'movie' => 'vote_average.desc', 'tv' => 'vote_average.desc'],
        'newest' => ['label' => 'Newest first', 'movie' => 'primary_release_date.desc', 'tv' => 'first_air_date.desc'],
        'oldest' => ['label' => 'Oldest first', 'movie' => 'primary_release_date.asc', 'tv' => 'first_air_date.asc'],
        'title' => ['label' => 'A–Z', 'movie' => 'title.asc', 'tv' => 'name.asc'],
    ];

    /**
     * Runtime buckets, in minutes.
     *
     * Buckets rather than two number fields because nobody looking for something to watch tonight
     * thinks in "97 minutes"; they think "something short". Movies only — TMDB's TV discover has no
     * runtime parameter, and an episode length would be the wrong number anyway.
     *
     * @var array<string, array{label: string, gte: int|null, lte: int|null}>
     */
    public const RUNTIMES = [
        'short' => ['label' => 'Under 90 min', 'gte' => null, 'lte' => 89],
        'medium' => ['label' => '90–120 min', 'gte' => 90, 'lte' => 120],
        'long' => ['label' => 'Over 2 hours', 'gte' => 121, 'lte' => null],
    ];

    /**
     * Original languages offered, as ISO 639-1 code => English display name.
     *
     * A deliberate shortlist rather than all ~180 codes TMDB knows: a select with 180 entries is a
     * worse control than one with fifteen, and the tail is almost entirely titles with no poster.
     * The Nordic languages lead after English because this site is built for a Danish audience.
     *
     * @var array<string, string>
     */
    public const LANGUAGES = [
        'en' => 'English',
        'da' => 'Danish',
        'sv' => 'Swedish',
        'no' => 'Norwegian',
        'fi' => 'Finnish',
        'is' => 'Icelandic',
        'de' => 'German',
        'fr' => 'French',
        'es' => 'Spanish',
        'it' => 'Italian',
        'ja' => 'Japanese',
        'ko' => 'Korean',
        'zh' => 'Chinese',
        'hi' => 'Hindi',
        'pt' => 'Portuguese',
        'ru' => 'Russian',
    ];

    /**
     * @param  array<int, int>  $genreIds  TMDB genre ids, valid for this media type.
     * @param  bool  $matchAllGenres  True (the default): a title must carry every genre. False: any one will do.
     * @param  array<int, int>  $castIds  TMDB person ids every result must feature.
     * @param  string|null  $runtime  A key of {@see self::RUNTIMES}, or null for any length.
     * @param  string|null  $language  An ISO 639-1 code from {@see self::LANGUAGES}, or null for any.
     * @param  string  $sort  A key of {@see self::SORTS}.
     */
    public function __construct(
        public readonly MediaType $mediaType,
        public readonly array $genreIds,
        public readonly bool $matchAllGenres,
        public readonly array $castIds,
        public readonly ?int $fromYear,
        public readonly ?int $toYear,
        public readonly ?float $minRating,
        public readonly ?string $runtime,
        public readonly ?string $language,
        public readonly string $sort,
    ) {}

    /**
     * Build a query from raw UI state, clamping everything into range.
     *
     * Every one of these values is reachable by editing the address bar, so nothing here trusts its
     * input: ids are cast and deduplicated, years are clamped to a real range and swapped if they
     * arrive backwards, and any key that isn't an option we offer falls back to the default rather
     * than being passed on to TMDB.
     *
     * @param  array<string, mixed>  $state
     */
    public static function fromState(array $state): self
    {
        $latestYear = (int) Carbon::now()->year + 1;

        $from = self::clampYear($state['fromYear'] ?? null, $latestYear);
        $to = self::clampYear($state['toYear'] ?? null, $latestYear);

        // A backwards range ("2010 to 1990") is a slip, not an empty result. Swapping it is what
        // the visitor meant, and it keeps the two selects from having to police each other.
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $rating = (float) ($state['minRating'] ?? 0);

        return new self(
            mediaType: $state['mediaType'] instanceof MediaType
                ? $state['mediaType']
                : (MediaType::tryFrom((string) ($state['mediaType'] ?? '')) ?? MediaType::Movie),
            genreIds: self::ids($state['genreIds'] ?? []),
            // Defaults to "all", so every chip a visitor adds makes the result set smaller. Genres
            // are the only filter here that *could* widen it, and a surface whose whole premise is
            // narrowing shouldn't have one control quietly working the other way.
            //
            // filter_var rather than a cast: this arrives from the query string, where `all=false`
            // is a string that casts to true — the exact opposite of what it says.
            matchAllGenres: filter_var(
                $state['matchAllGenres'] ?? true,
                FILTER_VALIDATE_BOOL,
                FILTER_NULL_ON_FAILURE,
            ) ?? true,
            castIds: self::ids($state['castIds'] ?? []),
            fromYear: $from,
            toYear: $to,
            // 0 is the "off" position of the slider, not a filter for "rated at least nothing",
            // and anything outside TMDB's 0–10 scale is not a rating at all. Snapped to the
            // half-points the slider actually offers so the chip and the control always agree.
            minRating: $rating > 0 && $rating <= 10 ? round($rating * 2) / 2 : null,
            runtime: isset(self::RUNTIMES[$state['runtime'] ?? '']) ? (string) $state['runtime'] : null,
            language: isset(self::LANGUAGES[$state['language'] ?? '']) ? (string) $state['language'] : null,
            sort: isset(self::SORTS[$state['sort'] ?? '']) ? (string) $state['sort'] : 'popular',
        );
    }

    /**
     * Whether the visitor has narrowed anything at all.
     *
     * Drives the resting state of the page: with nothing set there is no result set to show, and
     * showing "0 results" for a search nobody has made yet would be a lie.
     */
    public function isEmpty(): bool
    {
        return $this->activeCount() === 0;
    }

    /**
     * How many things the visitor is currently narrowing by.
     *
     * Counted the way it reads on screen — each genre and each actor is its own chip, so each one
     * counts — because this number labels the "Filters" button and explains an empty result set.
     * Sort order is excluded: it reorders results, it never removes any.
     */
    public function activeCount(): int
    {
        return count($this->genreIds)
            + count($this->castIds)
            + ($this->fromYear !== null || $this->toYear !== null ? 1 : 0)
            + ($this->minRating !== null ? 1 : 0)
            + ($this->runtime !== null ? 1 : 0)
            + ($this->language !== null ? 1 : 0);
    }

    /**
     * This query as TMDB discover parameters.
     *
     * Only the parameters that endpoint actually accepts for this media type. The free-text term is
     * never here — discover has no text query — and cast is omitted for series, because TMDB's TV
     * discover has no cast parameter at all. {@see TitleSearch} is what notices those gaps and
     * covers them another way.
     *
     * @return array<string, scalar>
     */
    public function discoverParams(): array
    {
        $isMovie = $this->mediaType === MediaType::Movie;
        $dateField = $isMovie ? 'primary_release_date' : 'first_air_date';

        $params = [
            'sort_by' => self::SORTS[$this->sort][$isMovie ? 'movie' : 'tv'],
            // Titles nobody can watch and titles with nothing to show are noise in a poster grid.
            'include_adult' => 'false',
        ];

        if ($this->genreIds !== []) {
            // TMDB's own operators: a comma means "and", a pipe means "or".
            $params['with_genres'] = implode($this->matchAllGenres ? ',' : '|', $this->genreIds);
        }

        // Cast filtering exists on TMDB's movie discover only. For series it is silently absent
        // here and handled from the actors' own credits instead — see TitleSearch::byCastCredits().
        if ($this->castIds !== [] && $isMovie) {
            $params['with_cast'] = implode(',', $this->castIds);
        }

        if ($this->fromYear !== null) {
            $params["{$dateField}.gte"] = "{$this->fromYear}-01-01";
        }

        if ($this->toYear !== null) {
            $params["{$dateField}.lte"] = "{$this->toYear}-12-31";
        }

        if ($this->minRating !== null) {
            $params['vote_average.gte'] = $this->minRating;
            $params['vote_count.gte'] = self::MIN_VOTES_FOR_RATING;
        }

        if ($this->runtime !== null && $isMovie) {
            $bucket = self::RUNTIMES[$this->runtime];

            if ($bucket['gte'] !== null) {
                $params['with_runtime.gte'] = $bucket['gte'];
            }

            if ($bucket['lte'] !== null) {
                $params['with_runtime.lte'] = $bucket['lte'];
            }
        }

        if ($this->language !== null) {
            $params['with_original_language'] = $this->language;
        }

        return $params;
    }

    /**
     * Whether a single result satisfies the filters that can be judged from a result row.
     *
     * The fallback path, used when results come from an actor's own credit list rather than from
     * discover — the only way to answer "series with this actor" — because a credit list arrives
     * unfiltered and TMDB cannot be asked to narrow it.
     *
     * Genre, year, rating and language all travel on the result row, so all four are honoured.
     * Runtime does not, and neither does the cast list; those two are reported to the visitor as
     * inapplicable rather than silently ignored ({@see TitleSearch::notices()}).
     */
    public function matches(MediaSummary $item): bool
    {
        if ($this->genreIds !== []) {
            $shared = array_intersect($this->genreIds, $item->genreIds);

            $satisfied = $this->matchAllGenres
                ? count($shared) === count($this->genreIds)
                : $shared !== [];

            if (! $satisfied) {
                return false;
            }
        }

        if ($this->fromYear !== null || $this->toYear !== null) {
            $year = $item->year();

            // An undated title cannot be shown to fall inside a year range, so it falls outside it.
            if ($year === null
                || ($this->fromYear !== null && $year < $this->fromYear)
                || ($this->toYear !== null && $year > $this->toYear)) {
                return false;
            }
        }

        // Unrated (null) is not "rated 0" — see MediaSummary::$voteAverage.
        if ($this->minRating !== null && ($item->voteAverage === null || $item->voteAverage < $this->minRating)) {
            return false;
        }

        return ! ($this->language !== null && $item->originalLanguage !== $this->language);
    }

    /**
     * The comparable value to order a locally-sorted result set by, for {@see self::$sort}.
     *
     * Used only on the paths that sort in PHP because TMDB could not be asked to
     * ({@see TitleSearch::byCastCredits()}). Descending orders are negated so a single ascending
     * sort covers every case.
     */
    public function sortValue(MediaSummary $item): int|string
    {
        return match ($this->sort) {
            'rating' => -(int) round(($item->voteAverage ?? 0) * 10),
            'newest' => -(int) ($item->year() ?? 0),
            'oldest' => $item->year() ?? PHP_INT_MAX,
            'title' => mb_strtolower($item->title),
            // "Most popular" has no popularity score on a credit row to sort by. TMDB already hands
            // credits back roughly by prominence, so the incoming order is the best available
            // answer; a constant keeps the sort stable and leaves that order intact.
            default => 0,
        };
    }

    /**
     * Cast a list of loosely-typed ids into unique positive ints.
     *
     * @param  mixed  $ids
     * @return array<int, int>
     */
    private static function ids($ids): array
    {
        return collect(is_array($ids) ? $ids : [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * A year from raw input, or null when it isn't one we offer.
     */
    private static function clampYear(mixed $year, int $latestYear): ?int
    {
        $year = (int) $year;

        return $year >= self::EARLIEST_YEAR && $year <= $latestYear ? $year : null;
    }
}
