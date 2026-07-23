<?php

namespace App\Livewire;

use App\Enums\MediaType;
use App\Services\MovieClient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The full listing for a single genre: its title, total count, and every title paginated.
 *
 * TMDB returns ~20 results per page and caps discovery at 500 pages, so "all titles" is presented
 * page by page rather than in one giant grid.
 */
#[Layout('components.layouts.app')]
class GenreShow extends Component
{
    /** TMDB's discover endpoint is capped at 500 pages. */
    private const MAX_PAGES = 500;

    /** How many pages ahead to warm in the cache so navigation feels instant. */
    private const PREFETCH_AHEAD = 3;

    /** Media type as the enum's backing value ("movie" or "tv"). */
    public string $type;

    /** TMDB genre id. */
    public int $genreId;

    /** Current page, kept in the URL so the listing is shareable/back-button friendly. */
    #[Url]
    public int $page = 1;

    /** Total pages available (capped), persisted so page actions can clamp against it. */
    public int $totalPages = 1;

    public function mount(string $type, int $id): void
    {
        // Reject anything that isn't a real media type before doing any work.
        $this->type = (MediaType::tryFrom($type) ?? abort(404))->value;
        $this->genreId = $id;
        $this->page = max(1, $this->page);
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
        $this->dispatch('paged');
    }

    public function nextPage(): void
    {
        // Clamp to the last known page so arrow keys can't run past the end.
        $this->page = min($this->page + 1, max(1, $this->totalPages));
        $this->dispatch('paged');
    }

    /**
     * Warm the cache for a window of pages around the current one (the next few, plus the
     * previous), so navigating lands on already-cached data instead of a fresh TMDB round-trip.
     *
     * Runs as its own background request (triggered after the page renders) and produces no
     * visible output, so it never blocks the page the user is looking at.
     */
    public function prefetchAround(): void
    {
        $client = app(MovieClient::class);
        $mediaType = MediaType::from($this->type);

        $start = max(1, $this->page - 1);
        $end = min(max(1, $this->totalPages), $this->page + self::PREFETCH_AHEAD);

        for ($page = $start; $page <= $end; $page++) {
            if ($page === $this->page) {
                continue; // already loaded by render()
            }
            $client->discoverByGenre($this->genreId, $mediaType, $page);
        }

        // Nothing visible changed — skip re-rendering and sending HTML back.
        $this->skipRender();
    }

    public function render()
    {
        $client = app(MovieClient::class);
        $mediaType = MediaType::from($this->type);

        // A valid genre id is required; unknown ids 404.
        $genre = $client->genres($mediaType)->get($this->genreId) ?? abort(404);

        $result = $client->discoverByGenre($this->genreId, $mediaType, $this->page);
        $this->totalPages = min($result->totalPages, self::MAX_PAGES);

        return view('livewire.genre-show', [
            'genre' => $genre,
            'result' => $result,
            'currentType' => $mediaType,
        ]);
    }
}
