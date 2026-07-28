<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithMediaType;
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
    use InteractsWithMediaType;

    /** TMDB title id, from the route. Locked so it can't be tampered with client-side. */
    #[Locked]
    public int $mediaId;

    public function mount(string $type, int $id): mixed
    {
        // Anything that isn't a media type this site serves goes back to the frontpage.
        if (! $this->resolveMediaType($type)) {
            return null;
        }

        $this->mediaId = $id;

        // No title with this id? Send the visitor back to the frontpage rather than showing a dead
        // page — and say so, because a redirect nobody asked for is baffling on its own.
        if (app(MovieClient::class)->detail($id, $this->mediaType) === null) {
            session()->flash('toast', "We couldn't find that title.");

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
            ->where('media_type', $this->mediaType)
            ->exists();
    }

    /**
     * Add this title to the wishlist, or take it off if it's already there.
     */
    public function toggleWishlist(): mixed
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            // The intended URL has to be rebuilt from the component's own state: this action posts
            // to /livewire/update, so url()->current() would send the visitor to the update
            // endpoint after signing in rather than back to the title they were looking at.
            session()->put('url.intended', url("/{$this->mediaType->routeSegment()}/{$this->mediaId}"));

            return $this->redirect(route('login'), navigate: true);
        }

        $saved = $user->wishlistItems()
            ->where('tmdb_id', $this->mediaId)
            ->where('media_type', $this->mediaType);

        if ($saved->exists()) {
            $saved->delete();
        } else {
            // firstOrCreate rather than create: a double-click fires the action twice, and the
            // unique index would turn the second insert into a 500.
            $user->wishlistItems()->firstOrCreate([
                'tmdb_id' => $this->mediaId,
                'media_type' => $this->mediaType,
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

        // Present because mount() redirected away when it wasn't (cache hit here).
        $detail = $client->detail($this->mediaId, $this->mediaType);

        return view('livewire.media-show', [
            'detail' => $detail,
        ]);
    }
}
