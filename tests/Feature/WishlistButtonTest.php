<?php

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Livewire\MediaShow;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class WishlistButtonTest extends TestCase
{
    use RefreshDatabase;

    private function fakeMovie(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'overview' => 'A ticking-time-bomb insomniac…',
                'release_date' => '1999-10-15',
                'genres' => [['id' => 18, 'name' => 'Drama']],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);
    }

    private function fakeSeries(): void
    {
        Http::fake([
            '*/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'overview' => 'Seven noble families fight…',
                'first_air_date' => '2011-04-17',
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
        ]);
    }

    public function test_a_guest_is_redirected_to_login_when_toggling(): void
    {
        $this->fakeMovie();

        Livewire::test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->call('toggleWishlist')
            ->assertRedirect(route('login'));
    }

    public function test_a_guest_is_sent_back_to_the_detail_page_after_logging_in(): void
    {
        $this->fakeMovie();

        Livewire::test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->call('toggleWishlist');

        // Not the /livewire/update endpoint the action actually posts to.
        $this->assertSame(url('/movie/550'), session('url.intended'));
    }

    public function test_a_guest_toggle_saves_nothing(): void
    {
        $this->fakeMovie();

        Livewire::test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->call('toggleWishlist');

        $this->assertSame(0, WishlistItem::count());
    }

    public function test_an_authenticated_user_can_add_a_title_to_their_wishlist(): void
    {
        $this->fakeMovie();
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->call('toggleWishlist');

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $user->id,
            'tmdb_id' => 550,
            'media_type' => 'movie',
        ]);
        $this->assertSame(1, WishlistItem::count());
    }

    public function test_toggling_a_saved_title_removes_it(): void
    {
        $this->fakeMovie();
        $user = User::factory()->create();
        $user->wishlistItems()->create(['tmdb_id' => 550, 'media_type' => MediaType::Movie]);

        Livewire::actingAs($user)
            ->test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->call('toggleWishlist');

        $this->assertSame(0, WishlistItem::count());
    }

    public function test_the_button_offers_to_add_when_the_title_is_not_saved(): void
    {
        $this->fakeMovie();

        Livewire::actingAs(User::factory()->create())
            ->test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->assertSee('Add to wishlist')
            ->assertDontSee('Remove from wishlist');
    }

    public function test_the_button_offers_to_remove_when_the_title_is_saved(): void
    {
        $this->fakeMovie();
        $user = User::factory()->create();
        $user->wishlistItems()->create(['tmdb_id' => 550, 'media_type' => MediaType::Movie]);

        Livewire::actingAs($user)
            ->test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->assertSee('Remove from wishlist');
    }

    public function test_the_label_flips_without_a_page_reload(): void
    {
        $this->fakeMovie();

        Livewire::actingAs(User::factory()->create())
            ->test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->assertSee('Add to wishlist')
            ->call('toggleWishlist')
            ->assertSee('Remove from wishlist')
            ->assertDontSee('Add to wishlist');
    }

    public function test_toggling_only_affects_the_acting_users_wishlist(): void
    {
        $this->fakeMovie();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $other->wishlistItems()->create(['tmdb_id' => 550, 'media_type' => MediaType::Movie]);

        Livewire::actingAs($user)
            ->test(MediaShow::class, ['type' => 'movie', 'id' => 550])
            ->call('toggleWishlist');

        $this->assertSame(1, $other->wishlistItems()->count());
        $this->assertSame(1, $user->wishlistItems()->count());
    }

    public function test_saving_from_the_series_route_stores_the_tv_media_type(): void
    {
        $this->fakeSeries();
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(MediaShow::class, ['type' => 'series', 'id' => 1399])
            ->call('toggleWishlist');

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $user->id,
            'tmdb_id' => 1399,
            'media_type' => 'tv',
        ]);
    }

    public function test_a_guest_returning_from_a_series_page_lands_back_on_series_not_tv(): void
    {
        $this->fakeSeries();

        Livewire::test(MediaShow::class, ['type' => 'series', 'id' => 1399])
            ->call('toggleWishlist');

        $this->assertSame(url('/series/1399'), session('url.intended'));
    }
}
