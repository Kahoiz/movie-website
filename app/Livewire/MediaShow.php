<?php

namespace App\Livewire;

use App\Enums\MediaType;
use App\Models\User;
use App\Services\MovieClient;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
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
        // frontpage rather than showing a dead page.
        if (app(MovieClient::class)->detail($id, MediaType::from($this->type)) === null) {
            return $this->redirect(url('/'), navigate: true);
        }

        return null;
    }

    /**
     * Is this title already on the signed-in user's wishlist? Always false for guests, so the button
     * reads "Add to wishlist" until they sign in.
     */
    #[Computed]
    public function inWishlist(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->wishlistItems()
            ->where('tmdb_id', $this->mediaId)
            ->where('media_type', MediaType::from($this->type))
            ->exists();
    }

    /**
     * Add this title to the wishlist, or take it off if it's already there.
     */
    public function toggleWishlist(): mixed
    {
        $mediaType = MediaType::from($this->type);
        $user = Auth::user();

        if (! $user instanceof User) {
            // The intended URL has to be rebuilt from the component's own state: this action posts
            // to /livewire/update, so url()->current() would send the visitor to the update
            // endpoint after signing in rather than back to the title they were looking at.
            session()->put('url.intended', url("/{$mediaType->routeSegment()}/{$this->mediaId}"));

            return $this->redirect(route('login'), navigate: true);
        }

        $saved = $user->wishlistItems()
            ->where('tmdb_id', $this->mediaId)
            ->where('media_type', $mediaType);

        if ($saved->exists()) {
            $saved->delete();
        } else {
            // firstOrCreate rather than create: a double-click fires the action twice, and the
            // unique index would turn the second insert into a 500.
            $user->wishlistItems()->firstOrCreate([
                'tmdb_id' => $this->mediaId,
                'media_type' => $mediaType,
            ]);
        }

        // Computed properties are cached for the request — clear it so the button re-renders with
        // the state it has now, not the one it had when the action started.
        unset($this->inWishlist);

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
