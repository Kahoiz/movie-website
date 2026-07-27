<?php

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Livewire\Wishlist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class WishlistPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Fake the two titles used across these tests, plus a 404 for the "TMDB forgot it" case.
     */
    private function fakeTitles(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'overview' => 'A ticking-time-bomb insomniac…',
                'release_date' => '1999-10-15',
                'poster_path' => '/poster.jpg',
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
            '*/tv/1399*' => Http::response([
                'id' => 1399,
                'name' => 'Game of Thrones',
                'overview' => 'Seven noble families fight…',
                'first_air_date' => '2011-04-17',
                'poster_path' => '/got.jpg',
                'genres' => [],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
            ], 200),
            '*/movie/999*' => Http::response(['status_code' => 34], 404),
        ]);
    }

    private function userWithMovie(): User
    {
        $user = User::factory()->create();
        $user->wishlistItems()->create(['tmdb_id' => 550, 'media_type' => MediaType::Movie]);

        return $user;
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/wishlist')->assertRedirect(route('login'));
    }

    public function test_it_lists_the_users_saved_titles(): void
    {
        $this->fakeTitles();

        $this->actingAs($this->userWithMovie())
            ->get('/wishlist')
            ->assertOk()
            ->assertSee('Fight Club')
            ->assertSee('/movie/550', escape: false);
    }

    public function test_it_shows_movies_and_series_under_their_own_headings(): void
    {
        $this->fakeTitles();
        $user = $this->userWithMovie();
        $user->wishlistItems()->create(['tmdb_id' => 1399, 'media_type' => MediaType::Tv]);

        $this->actingAs($user)
            ->get('/wishlist')
            ->assertOk()
            ->assertSee('Movies')
            ->assertSee('Series')
            ->assertSee('Fight Club')
            ->assertSee('Game of Thrones')
            ->assertSeeInOrder(['Movies', 'Fight Club', 'Series', 'Game of Thrones']);
    }

    public function test_a_section_is_omitted_when_that_type_is_empty(): void
    {
        $this->fakeTitles();

        // Only a movie is saved, so there should be no Series heading at all.
        $this->actingAs($this->userWithMovie())
            ->get('/wishlist')
            ->assertOk()
            ->assertSee('Movies')
            ->assertDontSee('Series');
    }

    public function test_it_does_not_show_another_users_titles(): void
    {
        $this->fakeTitles();
        $other = User::factory()->create();
        $other->wishlistItems()->create(['tmdb_id' => 1399, 'media_type' => MediaType::Tv]);

        $this->actingAs($this->userWithMovie())
            ->get('/wishlist')
            ->assertOk()
            ->assertSee('Fight Club')
            ->assertDontSee('Game of Thrones');
    }

    public function test_an_empty_wishlist_shows_the_empty_state(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/wishlist')
            ->assertOk()
            ->assertSee('Nothing saved yet');
    }

    public function test_a_title_tmdb_cannot_resolve_is_skipped(): void
    {
        $this->fakeTitles();
        $user = $this->userWithMovie();
        $user->wishlistItems()->create(['tmdb_id' => 999, 'media_type' => MediaType::Movie]);

        // The unresolvable row is skipped rather than rendering a broken card or blowing up…
        $this->actingAs($user)
            ->get('/wishlist')
            ->assertOk()
            ->assertSee('Fight Club');

        // …and it is left in the database, since a TMDB hiccup must not destroy saved data.
        $this->assertSame(2, $user->wishlistItems()->count());
    }

    public function test_a_title_can_be_removed(): void
    {
        $this->fakeTitles();
        $user = $this->userWithMovie();
        $item = $user->wishlistItems()->first();

        Livewire::actingAs($user)
            ->test(Wishlist::class)
            ->assertSee('Fight Club')
            ->call('remove', $item->id)
            // Assert the card's link is gone rather than the title: the undo toast names the title
            // it just removed, so the bare string is still (correctly) on the page.
            ->assertDontSee('/movie/550', escape: false);

        $this->assertSame(0, $user->wishlistItems()->count());
    }

    public function test_cards_wire_up_the_press_and_hold_affordance(): void
    {
        $this->fakeTitles();
        $user = $this->userWithMovie();
        $item = $user->wishlistItems()->first();

        // The name has to match the Alpine component registered in resources/js/app.js, and the ring
        // has to carry the class its keyframe is defined against in resources/css/app.css. Rename
        // either without the other and the gesture silently stops working.
        $this->actingAs($user)
            ->get('/wishlist')
            ->assertOk()
            ->assertSee("holdToRemove({$item->id})", escape: false)
            ->assertSee('hold-ring', escape: false);
    }

    public function test_removing_another_users_row_does_nothing(): void
    {
        $this->fakeTitles();
        $other = User::factory()->create();
        $othersItem = $other->wishlistItems()->create(['tmdb_id' => 1399, 'media_type' => MediaType::Tv]);

        Livewire::actingAs($this->userWithMovie())
            ->test(Wishlist::class)
            ->call('remove', $othersItem->id);

        $this->assertSame(1, $other->wishlistItems()->count());
    }

    public function test_undo_restores_a_removed_title(): void
    {
        $this->fakeTitles();
        $user = $this->userWithMovie();
        $item = $user->wishlistItems()->first();

        Livewire::actingAs($user)
            ->test(Wishlist::class)
            ->call('remove', $item->id)
            ->call('undoRemove')
            ->assertSee('Fight Club');

        $this->assertSame(1, $user->wishlistItems()->count());
    }

    public function test_undo_restores_the_original_saved_position(): void
    {
        $this->fakeTitles();
        $user = User::factory()->create();

        // Saved first, so it sits last in a newest-first list. created_at has to be set outside the
        // create() call — it isn't fillable, so passing it in would be silently dropped.
        $oldest = $user->wishlistItems()->create(['tmdb_id' => 550, 'media_type' => MediaType::Movie]);
        $oldest->created_at = now()->subDays(5);
        $oldest->save();
        $user->wishlistItems()->create(['tmdb_id' => 1399, 'media_type' => MediaType::Tv]);

        Livewire::actingAs($user)
            ->test(Wishlist::class)
            ->call('remove', $oldest->id)
            ->call('undoRemove');

        // Restoring must keep the original timestamp, or the card jumps to the front of the list.
        $this->assertTrue(
            $user->wishlistItems()->where('tmdb_id', 550)->first()->created_at->isSameDay(now()->subDays(5))
        );
    }

    public function test_undo_does_nothing_when_nothing_was_removed(): void
    {
        $this->fakeTitles();
        $user = $this->userWithMovie();

        Livewire::actingAs($user)
            ->test(Wishlist::class)
            ->call('undoRemove');

        $this->assertSame(1, $user->wishlistItems()->count());
    }
}
