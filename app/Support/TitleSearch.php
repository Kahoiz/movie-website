<?php

namespace App\Support;

use App\DTO\MediaPage;
use App\DTO\MediaSummary;
use App\DTO\SearchResult;
use App\Enums\MediaType;
use App\Services\MovieClient;
use Illuminate\Support\Collection;

/**
 * Runs a {@see SearchQuery} against TMDB.
 *
 * Almost every query is one call to TMDB's discover endpoint, which takes the whole filter set —
 * genres, cast, release window, rating, runtime, language, sort order — and answers it server-side.
 *
 * There is exactly one exception, and it is TMDB's, not ours: **TV discover has no cast parameter**.
 * Movie discover has `with_cast`; the TV equivalent simply does not exist, so "series with this
 * actor" cannot be asked of it in any form. Rather than disable the actor filter for series — the
 * seam showing through to the visitor — that case is answered from the other end, by reading the
 * actors' own credit lists and narrowing those here.
 *
 * | Query                     | Engine                                                      |
 * |---------------------------|-------------------------------------------------------------|
 * | anything without an actor | discover, entirely server-side                               |
 * | movies + actor            | discover, still server-side (`with_cast`)                    |
 * | series + actor            | the actors' credits, intersected, then filtered and paged here |
 *
 * Whatever genuinely cannot be applied comes back as a notice rather than being ignored.
 */
class TitleSearch
{
    /**
     * Results per page on the path that paginates here rather than at TMDB.
     *
     * Matched to TMDB's own page size so the grid's row lengths don't change depending on which
     * engine answered — the columns on the results grid are divisors of 20.
     */
    public const PER_PAGE = 20;

    public function __construct(private readonly MovieClient $client) {}

    /**
     * Run a query and return the requested page of it.
     *
     * @param  int  $page  1-based page number.
     */
    public function run(SearchQuery $query, int $page = 1): SearchResult
    {
        // An empty query is not "no answer" — it is the whole catalogue in the chosen sort order,
        // which is what discover returns when given nothing but `sort_by`. That is what lets the
        // search page open with results and its controls already to hand, rather than as a blank
        // form: narrowing then removes titles from something, instead of conjuring a first set.
        $page = max(1, $page);

        // Movie discover can filter by cast on its own; TV discover cannot, at all.
        if ($query->castIds !== [] && $query->mediaType === MediaType::Tv) {
            return $this->byCastCredits($query, $page);
        }

        return $this->byDiscover($query, $page);
    }

    /**
     * Hand the whole thing to TMDB and page through its answer.
     *
     * The fast path, and the one that sees the entire catalogue rather than a window of it.
     */
    private function byDiscover(SearchQuery $query, int $page): SearchResult
    {
        $result = $this->client->discover(
            $query->mediaType,
            $query->discoverParams(),
            min($page, SearchQuery::MAX_PAGES),
        );

        return new SearchResult(
            page: new MediaPage(
                items: $result->items,
                // The page we asked for, not the one TMDB echoed. They are the same in practice,
                // but the URL, the pagination controls and the component's own state all agree on
                // the request; letting the response redefine it would desync all three if TMDB ever
                // answered with something else, or omitted the field.
                page: min($page, SearchQuery::MAX_PAGES),
                totalResults: $result->totalResults,
                totalPages: min($result->totalPages, SearchQuery::MAX_PAGES),
            ),
            notices: $this->notices($query),
        );
    }

    /**
     * Series featuring the given people, built from those people's own credits.
     *
     * The only route to "series with this actor" that TMDB offers: its TV discover has no cast
     * parameter, but every person's record lists everything they are credited on. With more than one
     * actor the sets are intersected, so the result is series they are all in — the same meaning
     * `with_cast` has on the movie side, which is what keeps the two media types behaving alike.
     *
     * The remaining filters and the sort order are applied here, because a credit list arrives as
     * it is and TMDB cannot be asked to narrow it.
     */
    private function byCastCredits(SearchQuery $query, int $page): SearchResult
    {
        $items = $this->creditsFor($query->castIds, $query->mediaType)
            ->filter(fn (MediaSummary $item) => $query->matches($item))
            ->sortBy(fn (MediaSummary $item) => $query->sortValue($item))
            ->values();

        $totalPages = (int) ceil($items->count() / self::PER_PAGE);
        $page = max(1, min($page, max(1, $totalPages)));

        return new SearchResult(
            page: new MediaPage(
                items: $items->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->values(),
                page: $page,
                totalResults: $items->count(),
                totalPages: $totalPages,
            ),
            notices: $this->notices($query, fromCredits: $items->isNotEmpty()),
        );
    }

    /**
     * Every title of this media type that all the given people are credited on, keyed by title id.
     *
     * Acting, crew and guest credits all count: the chip is a person, not a job, so a director's
     * work belongs in the answer as much as an actor's roles do. Each person costs one cached
     * request — the same one their own page uses.
     *
     * @param  array<int, int>  $personIds
     * @return Collection<int, MediaSummary>
     */
    private function creditsFor(array $personIds, MediaType $mediaType): Collection
    {
        $shared = null;

        foreach ($personIds as $personId) {
            $person = $this->client->person($personId);

            // An id TMDB doesn't know narrows the result to nothing rather than being skipped —
            // skipping it would quietly widen a search the visitor asked to narrow.
            if ($person === null) {
                return collect();
            }

            $credits = $person->acting
                ->merge($person->crew)
                ->merge($person->cameos)
                ->map(fn (array $credit) => $credit['summary'])
                ->filter(fn (MediaSummary $item) => $item->mediaType === $mediaType)
                ->keyBy(fn (MediaSummary $item) => $item->id);

            $shared = $shared === null ? $credits : $shared->intersectByKeys($credits);

            if ($shared->isEmpty()) {
                return collect();
            }
        }

        return $shared ?? collect();
    }

    /**
     * Everything about this answer the visitor deserves to be told, in their language.
     *
     * The single place notices are assembled. Each one names what happened, why, and — where there
     * is one — the way to get the answer anyway. Silence means the query was honoured as asked.
     *
     * @param  bool  $fromCredits  True when the results came from {@see self::byCastCredits()}.
     * @return Collection<int, string>
     */
    private function notices(SearchQuery $query, bool $fromCredits = false): Collection
    {
        $notices = collect();

        if ($query->runtime !== null && $query->mediaType === MediaType::Tv) {
            $notices->push('Length isn’t part of your results: TMDB only records a runtime for movies. Switch to Movies to use it.');
        }

        // A credit list is every screen credit a person has, so the result includes crew work and
        // one-off appearances alongside starring roles — which is not what a chip that reads like a
        // cast filter promises. The movie side needs no such caveat: TMDB filters that one itself.
        if ($fromCredits) {
            $notices->push(
                'TMDB can’t filter series by cast, so these come from the credit list of everyone '
                .'you named — which includes crew work and guest appearances, not just starring roles.'
            );
        }

        return $notices;
    }
}
