<?php

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_has_many_wishlist_items(): void
    {
        $user = User::factory()->create();

        WishlistItem::factory()->count(3)->for($user)->create();

        $this->assertCount(3, $user->wishlistItems);
    }

    public function test_a_wishlist_item_belongs_back_to_its_user(): void
    {
        $user = User::factory()->create();

        $item = WishlistItem::factory()->for($user)->create();

        $this->assertTrue($item->user->is($user));
    }

    public function test_the_media_type_is_cast_to_the_enum(): void
    {
        WishlistItem::factory()->create([
            'tmdb_id' => 550,
            'media_type' => MediaType::Movie,
        ]);

        $item = WishlistItem::firstWhere('tmdb_id', 550);

        $this->assertSame(MediaType::Movie, $item->media_type);
    }

    public function test_the_same_title_cannot_be_wishlisted_twice_by_one_user(): void
    {
        $user = User::factory()->create();
        $attributes = ['user_id' => $user->id, 'tmdb_id' => 550, 'media_type' => MediaType::Movie];

        WishlistItem::create($attributes);

        $this->expectException(UniqueConstraintViolationException::class);

        WishlistItem::create($attributes);
    }

    public function test_the_same_tmdb_id_is_allowed_under_a_different_media_type(): void
    {
        $user = User::factory()->create();

        // TMDB ids are only unique within a media type: movie 550 and TV 550 are unrelated titles.
        WishlistItem::create(['user_id' => $user->id, 'tmdb_id' => 550, 'media_type' => MediaType::Movie]);
        WishlistItem::create(['user_id' => $user->id, 'tmdb_id' => 550, 'media_type' => MediaType::Tv]);

        $this->assertCount(2, $user->wishlistItems);
    }

    public function test_the_same_title_can_be_wishlisted_by_different_users(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        WishlistItem::create(['user_id' => $first->id, 'tmdb_id' => 550, 'media_type' => MediaType::Movie]);
        WishlistItem::create(['user_id' => $second->id, 'tmdb_id' => 550, 'media_type' => MediaType::Movie]);

        $this->assertSame(2, WishlistItem::where('tmdb_id', 550)->count());
    }

    public function test_deleting_a_user_deletes_their_wishlist_items(): void
    {
        $user = User::factory()->create();
        WishlistItem::factory()->count(2)->for($user)->create();

        $user->delete();

        $this->assertSame(0, WishlistItem::count());
    }

    public function test_of_type_returns_only_items_of_that_media_type(): void
    {
        $user = User::factory()->create();
        WishlistItem::factory()->count(2)->for($user)->create(['media_type' => MediaType::Movie]);
        WishlistItem::factory()->for($user)->create(['media_type' => MediaType::Tv]);

        $series = $user->wishlistItems()->ofType(MediaType::Tv)->get();

        $this->assertCount(1, $series);
        $this->assertSame(MediaType::Tv, $series->first()->media_type);
    }
}
