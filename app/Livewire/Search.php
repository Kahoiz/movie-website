<?php

namespace App\Livewire;

use App\DTO\Genre;
use App\DTO\MediaSummary;
use App\DTO\PersonSummary;
use App\DTO\SearchResult;
use App\Enums\MediaType;
use App\Services\MovieClient;
use App\Support\FeaturedGenres;
use App\Support\SearchQuery;
use App\Support\TitleSearch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The search surface: one bar that turns typed actors and genres into filters, and a rail for
 * everything that isn't a chip.
 *
 * This narrows the catalogue by what titles *are* — genre, cast, release window, rating, length,
 * language — rather than by what they are called. There is no free-text title search: looking a
 * known title up by name is a different job with a different answer, and the detail pages, genre
 * listings and person pages are already the routes to it.
 *
 * Everything the visitor narrows by lives in the URL, so a search can be shared, bookmarked and
 * reached with the back button. That is also why the component itself holds only loose state —
 * strings and id arrays — and hands it to {@see SearchQuery} to be validated: every one of these
 * values arrives from the address bar, where anything can be typed.
 *
 * The component does no TMDB work of its own beyond suggestions; {@see TitleSearch} owns running
 * the query, including the one case TMDB's discover endpoint cannot answer.
 */
#[Layout('components.layouts.app')]
class Search extends Component
{
    /** How much has to be typed before we start asking TMDB what it might be. */
    private const MIN_SUGGESTION_LENGTH = 2;

    /**
     * Movies or series, as this site's own URL segment rather than TMDB's "tv".
     *
     * @see MediaType::fromRouteSegment()
     */
    #[Url(as: 'type')]
    public string $type = 'movie';

    /** @var array<int, int> TMDB genre ids, valid for the current media type. */
    #[Url(as: 'genre')]
    public array $genreIds = [];

    /**
     * True: a title must carry every chosen genre. False: any one of them is enough.
     *
     * Defaults to true so that adding a chip always makes the result set smaller. With "any", a
     * second genre *widens* the results, which is the opposite of what every other control on this
     * surface does and the opposite of what the page tells the visitor when nothing matches.
     */
    #[Url(as: 'all')]
    public bool $matchAllGenres = true;

    /** @var array<int, int> TMDB person ids every result must feature. */
    #[Url(as: 'with')]
    public array $castIds = [];

    /**
     * The release window, as strings.
     *
     * Strings rather than ints because these are bound to two `<select>`s whose "no limit" option
     * has an empty value, and an empty string is not an int. {@see SearchQuery::fromState()} is
     * what turns them into years, and it has to cope with arbitrary input from the URL anyway.
     */
    #[Url(as: 'from')]
    public string $fromYear = '';

    #[Url(as: 'to')]
    public string $toYear = '';

    /** Minimum TMDB score, 0 for "any". */
    #[Url(as: 'rating')]
    public float $minRating = 0;

    /** A key of {@see SearchQuery::RUNTIMES}, or '' for any length. */
    #[Url(as: 'length')]
    public string $runtime = '';

    /** An ISO 639-1 code from {@see SearchQuery::LANGUAGES}, or '' for any language. */
    #[Url(as: 'lang')]
    public string $language = '';

    /** A key of {@see SearchQuery::SORTS}. */
    #[Url]
    public string $sort = 'popular';

    #[Url]
    public int $page = 1;

    /** Pages available for the current search, persisted so the paging actions can clamp to it. */
    public int $totalPages = 1;

    /**
     * What is currently typed in the bar, before it becomes anything.
     *
     * Deliberately not in the URL: it is a half-finished thought, and a shared link should carry
     * the search that was made, not the letters someone was in the middle of typing.
     */
    public string $draft = '';

    /**
     * The TMDB client.
     *
     * Resolved per call rather than held as a property: Livewire serialises public state into every
     * request payload, and a service object has no business travelling in it.
     */
    private function client(): MovieClient
    {
        return app(MovieClient::class);
    }

    /**
     * Any change to what is being searched for sends the visitor back to page one.
     *
     * Without this, narrowing a search while on page 9 lands on page 9 of a much shorter result
     * set — usually an empty one, which reads as "nothing matched" when plenty did.
     */
    public function updated(string $property): void
    {
        if (! in_array($property, ['page', 'draft'], true)) {
            $this->page = 1;
        }
    }

    /**
     * Switch between movies and series, carrying the chosen genres across.
     *
     * The two have separate genre lists, so the ids have to be re-pointed at their equivalents or
     * they would silently stop matching anything — see {@see FeaturedGenres::translate()}.
     */
    public function setType(string $type): void
    {
        $target = MediaType::fromRouteSegment($type) ?? MediaType::Movie;
        $current = $this->mediaType();

        if ($target === $current) {
            return;
        }

        $client = $this->client();

        $this->genreIds = FeaturedGenres::translate(
            $this->query()->genreIds,
            $client->genres($current),
            $client->genres($target),
        );

        $this->type = $target->routeSegment();
        $this->page = 1;
    }

    /** Add or remove a genre. The rail and the suggestion list both come through here. */
    public function toggleGenre(int $id): void
    {
        // Off the validated query, so a toggle also launders whatever was in the URL beforehand.
        $current = $this->query()->genreIds;

        $this->genreIds = in_array($id, $current, true)
            ? array_values(array_diff($current, [$id]))
            : [...$current, $id];

        $this->draft = '';
        $this->page = 1;
    }

    public function addPerson(int $id): void
    {
        $current = $this->query()->castIds;

        $this->castIds = in_array($id, $current, true) ? $current : [...$current, $id];

        $this->draft = '';
        $this->page = 1;
    }

    public function removePerson(int $id): void
    {
        $this->castIds = array_values(array_diff($this->query()->castIds, [$id]));
        $this->page = 1;
    }

    public function clearYears(): void
    {
        $this->fromYear = '';
        $this->toYear = '';
        $this->page = 1;
    }

    public function clearRating(): void
    {
        $this->minRating = 0;
        $this->page = 1;
    }

    public function clearRuntime(): void
    {
        $this->runtime = '';
        $this->page = 1;
    }

    public function clearLanguage(): void
    {
        $this->language = '';
        $this->page = 1;
    }

    /** Back to an empty search — the media type and sort order are how you look, not what you asked for. */
    public function resetAll(): void
    {
        $this->draft = '';
        $this->genreIds = [];
        $this->matchAllGenres = true;
        $this->castIds = [];
        $this->fromYear = '';
        $this->toYear = '';
        $this->minRating = 0;
        $this->runtime = '';
        $this->language = '';
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
        $this->dispatch('paged');
    }

    public function nextPage(): void
    {
        // Clamped to the last known page so a held arrow key can't run past the end.
        $this->page = min($this->page + 1, max(1, $this->totalPages));
        $this->dispatch('paged');
    }

    #[Computed]
    public function mediaType(): MediaType
    {
        return MediaType::fromRouteSegment($this->type) ?? MediaType::Movie;
    }

    /** This component's loose state, validated and clamped. */
    #[Computed]
    public function query(): SearchQuery
    {
        return SearchQuery::fromState([
            'mediaType' => $this->mediaType(),
            'genreIds' => $this->genreIds,
            'matchAllGenres' => $this->matchAllGenres,
            'castIds' => $this->castIds,
            'fromYear' => $this->fromYear,
            'toYear' => $this->toYear,
            'minRating' => $this->minRating,
            'runtime' => $this->runtime,
            'language' => $this->language,
            'sort' => $this->sort,
        ]);
    }

    #[Computed]
    public function result(): SearchResult
    {
        return app(TitleSearch::class)->run($this->query(), $this->page);
    }

    /** @return Collection<int, Genre> Every genre TMDB has for the current media type, keyed by id. */
    #[Computed]
    public function allGenres(): Collection
    {
        return $this->client()->genres($this->mediaType());
    }

    /**
     * The genre list as the rail shows it: the frontpage's nine first, then everything else A–Z.
     *
     * The nine are the ones the site has already taught this visitor, so they are where a hand goes
     * first; the rest are alphabetical because past those nine there is no meaningful ranking.
     *
     * @return Collection<int, Genre>
     */
    #[Computed]
    public function genreOptions(): Collection
    {
        $featured = FeaturedGenres::resolve($this->allGenres(), $this->mediaType());

        // Flipped to a lookup rather than searching $featured per genre, which was a nested scan.
        $featuredIds = $featured->map(fn (Genre $genre) => $genre->id)->flip();

        $rest = $this->allGenres()
            ->reject(fn (Genre $genre) => $featuredIds->has($genre->id))
            ->sortBy(fn (Genre $genre) => $genre->name);

        return $featured->concat($rest->all())->values();
    }

    /**
     * @return Collection<int, Genre> The chosen genres, in the order they were chosen.
     *
     * Reads the ids off the validated query rather than off the property: `?genre[]=abc` is a
     * request anyone can make, and it must produce no chip, not an error.
     */
    #[Computed]
    public function selectedGenres(): Collection
    {
        return collect($this->query()->genreIds)
            ->map(fn (int $id) => $this->allGenres()->get($id))
            ->filter()
            ->values();
    }

    /** @return Collection<int, PersonSummary> The chosen people, with their names put back on. */
    #[Computed]
    public function selectedPeople(): Collection
    {
        $client = $this->client();

        return collect($this->query()->castIds)
            ->map(fn (int $id) => $client->personSummary($id))
            ->filter()
            ->values();
    }

    /**
     * What the letters in the bar might be naming, grouped by kind.
     *
     * Both groups do the same thing when picked — add a filter — so the grouping is purely so a
     * visitor can tell a person from a genre at a glance. Names go to TMDB, because there are
     * hundreds of thousands of them; genres are matched locally against the couple of dozen this
     * media type has. Already-chosen ones are dropped: offering a filter that is already on does
     * nothing when clicked.
     *
     * @return array{people: Collection<int, PersonSummary>, genres: Collection<int, Genre>}
     */
    #[Computed]
    public function suggestions(): array
    {
        $draft = trim($this->draft);

        if (mb_strlen($draft) < self::MIN_SUGGESTION_LENGTH) {
            return ['people' => collect(), 'genres' => collect()];
        }

        $client = $this->client();
        $needle = mb_strtolower($draft);
        $query = $this->query();

        return [
            'people' => $client->searchPeople($draft, 6)
                ->reject(fn (PersonSummary $person) => in_array($person->id, $query->castIds, true))
                ->values(),
            'genres' => $this->genreOptions()
                ->filter(fn (Genre $genre) => str_contains(mb_strtolower($genre->name), $needle))
                ->reject(fn (Genre $genre) => in_array($genre->id, $query->genreIds, true))
                ->take(4)
                ->values(),
        ];
    }

    /**
     * Posters for the resting state's backdrop.
     *
     * The catalogue's current front page, effectively — whatever is most popular for the media type
     * being browsed, so switching Movies/Series changes the wall behind the bar. Titles TMDB has no
     * poster for are dropped rather than leaving holes in it.
     *
     * Costs nothing extra in practice: it is an ordinary cached discover call, and it is only ever
     * asked for when no search is running.
     *
     * @return Collection<int, MediaSummary>
     */
    #[Computed]
    public function backdropPosters(): Collection
    {
        return $this->client()
            ->discover($this->mediaType(), ['sort_by' => 'popularity.desc', 'include_adult' => 'false'])
            ->items
            ->filter(fn (MediaSummary $item) => $item->posterUrl() !== null)
            ->values();
    }

    /**
     * The years offered in the release-year selects, newest first.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function yearOptions(): array
    {
        return range((int) Carbon::now()->year + 1, SearchQuery::EARLIEST_YEAR);
    }

    public function render()
    {
        $result = $this->result();

        // Clamping here rather than in the action so a page number typed into the URL is corrected
        // too, and the pagination controls never offer a page that isn't there.
        $this->page = $result->page->page;
        $this->totalPages = max(1, $result->page->totalPages);

        return view('livewire.search', [
            'result' => $result,
            'currentType' => $this->mediaType(),
        ]);
    }
}
