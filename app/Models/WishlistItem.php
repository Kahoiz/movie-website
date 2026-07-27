<?php

namespace App\Models;

use App\Enums\MediaType;
use Database\Factories\WishlistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One title a user has saved. The row holds only the reference to TMDB — the title and cover are
 * resolved through MovieClient when the wishlist is rendered, so they can never drift from TMDB.
 *
 * @property int $id
 * @property int $user_id
 * @property int $tmdb_id
 * @property MediaType $media_type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @method static \Database\Factories\WishlistItemFactory factory($count = null, $state = [])
 * @method static Builder<static>|WishlistItem newModelQuery()
 * @method static Builder<static>|WishlistItem newQuery()
 * @method static Builder<static>|WishlistItem ofType(\App\Enums\MediaType $type)
 * @method static Builder<static>|WishlistItem query()
 * @method static Builder<static>|WishlistItem whereCreatedAt($value)
 * @method static Builder<static>|WishlistItem whereId($value)
 * @method static Builder<static>|WishlistItem whereMediaType($value)
 * @method static Builder<static>|WishlistItem whereTmdbId($value)
 * @method static Builder<static>|WishlistItem whereUpdatedAt($value)
 * @method static Builder<static>|WishlistItem whereUserId($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['user_id', 'tmdb_id', 'media_type'])]
class WishlistItem extends Model
{
    /** @use HasFactory<WishlistItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tmdb_id' => 'integer',
            'media_type' => MediaType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Limit the query to movies or to series — how the wishlist page lists the two separately.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, MediaType $type): void
    {
        $query->where('media_type', $type);
    }
}
