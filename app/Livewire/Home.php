<?php

namespace App\Livewire;

use App\Enums\MediaType;
use App\Services\MovieClient;
use App\Support\FeaturedGenres;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * The frontpage: featured genres for the selected media type, each shown as a row of a few titles
 * with its total count and a link to the full genre listing. Users can toggle between movies and
 * series (series show only the genres TMDB offers for TV).
 */
#[Layout('components.layouts.app')]
class Home extends Component
{
    /** Currently selected media type, stored as the enum's backing value for Livewire. */
    public string $mediaType = MediaType::Movie->value;

    /** Switch the frontpage between movies and series. */
    public function setMediaType(string $mediaType): void
    {
        $this->mediaType = (MediaType::tryFrom($mediaType) ?? MediaType::Movie)->value;
    }

    public function render()
    {
        $client = app(MovieClient::class);
        $mediaType = MediaType::from($this->mediaType);

        $rows = FeaturedGenres::resolve($client->genres($mediaType), $mediaType)
            ->map(fn ($genre) => [
                'genre' => $genre,
                'page' => $client->discoverByGenre($genre->id, $mediaType),
            ]);

        return view('livewire.home', [
            'rows' => $rows,
            // Named distinctly from the public string property $mediaType to avoid Livewire's
            // auto-injected property shadowing this enum in the view.
            'currentType' => $mediaType,
        ]);
    }

    /** @return Collection<int, array{value: string, label: string}> */
    #[Computed]
    public function mediaTypes(): Collection
    {
        return collect([
            ['value' => MediaType::Movie->value, 'label' => '🎬 Movies'],
            ['value' => MediaType::Tv->value, 'label' => '📺 Series'],
        ]);
    }
}
