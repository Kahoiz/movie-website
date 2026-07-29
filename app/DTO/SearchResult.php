<?php

namespace App\DTO;

use Illuminate\Support\Collection;

/**
 * The outcome of a search: a page of titles, plus anything the visitor deserves to be told about
 * how it was produced.
 *
 * A plain {@see MediaPage} would be enough if every filter could always be applied, but TMDB does
 * not offer all of them for both media types. When one cannot be honoured — a runtime filter
 * against series, which TMDB does not record — the result carries a notice saying so instead of
 * quietly returning something narrower or wider than what was asked for.
 */
final class SearchResult
{
    /**
     * @param  Collection<int, string>  $notices  Plain-language explanations of what could not be applied.
     */
    public function __construct(
        public readonly MediaPage $page,
        public readonly Collection $notices,
    ) {}

    /**
     * An empty result — no query has been made yet, or nothing matched.
     */
    public static function empty(): self
    {
        return new self(
            page: new MediaPage(items: collect(), page: 1, totalResults: 0, totalPages: 0),
            notices: collect(),
        );
    }
}
