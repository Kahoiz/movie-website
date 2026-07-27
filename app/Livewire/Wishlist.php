<?php

namespace App\Livewire;

use App\DTO\MediaSummary;
use App\Enums\MediaType;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\MovieClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The signed-in user's saved titles, split into movies and series.
 *
 * Rows hold only a TMDB reference
 */
#[Layout('components.layouts.app')]
#[Title('Your wishlist — CouchPotato')]
class Wishlist extends Component
{
    /**
     * The title most recently removed, kept so it can be put back.
     *
     * Holds the original created_at as well as the reference: restoring with a fresh timestamp
     * would send the card to the front of a newest-first list, which reads as a bug.
     *
     * @var array{tmdb_id: int, media_type: string, created_at: string}|null
     */
    public ?array $lastRemoved = null;

    /** Display title of the removed title, for the undo toast. */
    public ?string $lastRemovedTitle = null;

    /**
     * Take a title off the wishlist.
     *
     * The delete runs through the user's own relation, so an id belonging to somebody else simply
     * matches nothing — there is no ownership check to forget.
     */
    public function remove(int $itemId): void
    {
        $item = $this->user()->wishlistItems()->whereKey($itemId)->first();

        if ($item === null) {
            return;
        }

        $this->lastRemoved = [
            'tmdb_id' => $item->tmdb_id,
            'media_type' => $item->media_type->value,
            'created_at' => $item->created_at->toDateTimeString(),
        ];
        $this->lastRemovedTitle = app(MovieClient::class)
            ->detail($item->tmdb_id, $item->media_type)?->title;

        $item->delete();
    }

    /**
     * Put the last removed title back where it was.
     */
    public function undoRemove(): void
    {
        if ($this->lastRemoved === null) {
            return;
        }

        $item = $this->user()->wishlistItems()->firstOrNew([
            'tmdb_id' => $this->lastRemoved['tmdb_id'],
            'media_type' => MediaType::from($this->lastRemoved['media_type']),
        ]);

        if (! $item->exists) {
            // Set directly rather than mass-assigned: created_at isn't fillable, so passing it to
            // firstOrCreate would be dropped and the row would come back stamped "now" — sending
            // the restored card to the front of a newest-first list.
            $item->created_at = Carbon::parse($this->lastRemoved['created_at']);
        }

        $item->save();

        $this->dismissUndo();
    }

    /**
     * Drop the undo offer (the toast timed out, or the user waved it away).
     */
    public function dismissUndo(): void
    {
        $this->lastRemoved = null;
        $this->lastRemovedTitle = null;
    }

    public function render()
    {
        $saved = $this->user()->wishlistItems()->latest()->get();

        return view('livewire.wishlist', [
            'movies' => $this->resolve($saved->where('media_type', MediaType::Movie)),
            'series' => $this->resolve($saved->where('media_type', MediaType::Tv)),
        ]);
    }

    /**
     * Turn saved rows into cards, keyed by the row id so the remove button knows what to delete.
     *
     * A title TMDB no longer resolves (deleted, or a failed request) is skipped rather than rendered
     * as a broken card. The row is deliberately left in place: a transient TMDB failure must not
     * quietly destroy someone's saved list.
     *
     * @param  Collection<int, WishlistItem>  $items
     * @return Collection<int, array{id: int, summary: MediaSummary}>
     */
    private function resolve(Collection $items): Collection
    {
        $client = app(MovieClient::class);

        return $items
            ->map(fn (WishlistItem $item) => [
                'id' => $item->id,
                'detail' => $client->detail($item->tmdb_id, $item->media_type),
            ])
            ->filter(fn (array $row) => $row['detail'] !== null)
            ->map(fn (array $row) => [
                'id' => $row['id'],
                'summary' => $row['detail']->toSummary(),
            ])
            ->values();
    }

    /**
     * The signed-in user. The route is behind auth middleware, so there always is one.
     */
    private function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
