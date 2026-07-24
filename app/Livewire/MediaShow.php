<?php

namespace App\Livewire;

use App\Enums\MediaType;
use App\Services\MovieClient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The detail page for a single title: cover, backdrop, description, release year, genres, cast,
 * directors/creators, and a trailer (played in a modal).
 *
 * Reached via /movie/{id} and /series/{id}; the two routes pass the media type in as a default, so
 * one component serves both. An unknown id (or wrong media type) redirects to the frontpage.
 */
#[Layout('components.layouts.app')]
class MediaShow extends Component
{
    /**
     * Media type as the enum's backing value ("movie" or "tv"). Locked: it comes from the route and
     * must never be changed client-side (an invalid value would break MediaType::from in render()).
     */
    #[Locked]
    public string $type;

    /** TMDB title id, from the route. Locked so it can't be tampered with client-side. */
    #[Locked]
    public int $mediaId;

    public function mount(string $type, int $id): mixed
    {
        // Reject anything that isn't a real media type before doing any work.
        $this->type = (MediaType::tryFrom($type) ?? abort(404))->value;
        $this->mediaId = $id;

        // No title with this id (or it's the wrong media type)? Send the visitor back to the
        // frontpage rather than showing a dead page. The lookup is cached, so render() reuses it.
        if (app(MovieClient::class)->detail($id, MediaType::from($this->type)) === null) {
            return $this->redirect(url('/'), navigate: true);
        }

        return null;
    }

    public function render()
    {
        $client = app(MovieClient::class);
        $mediaType = MediaType::from($this->type);

        // Present because mount() redirected away when it wasn't (cache hit here).
        $detail = $client->detail($this->mediaId, $mediaType);

        return view('livewire.media-show', [
            'detail' => $detail,
        ]);
    }
}
