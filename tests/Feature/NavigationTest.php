<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The bottom tab bar that is the primary navigation below `lg`.
 *
 * Breakpoint behaviour itself is CSS and not observable here; what these cover is that the bar is
 * present on every page, that its four destinations are right for the visitor's auth state, and
 * that it says where the visitor currently is.
 */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTmdb(): void
    {
        Http::fake(['*' => Http::response([
            'genres' => [['id' => 28, 'name' => 'Action']],
            'page' => 1, 'total_pages' => 1, 'total_results' => 0, 'results' => [],
        ])]);
    }

    public function test_a_guest_gets_home_search_wishlist_and_sign_in(): void
    {
        $this->fakeTmdb();

        $response = $this->get('/search');

        $response->assertOk()
            ->assertSee('Home')
            ->assertSee('Search')
            ->assertSee('Wishlist')
            ->assertSee('Sign in')
            ->assertDontSee('Log out');
    }

    public function test_a_signed_in_visitor_gets_log_out_in_place_of_sign_in(): void
    {
        $this->fakeTmdb();

        $response = $this->actingAs(User::factory()->create())->get('/search');

        $response->assertOk()
            ->assertSee('Log out')
            ->assertDontSee('Sign in');
    }

    public function test_the_bar_marks_the_page_the_visitor_is_on(): void
    {
        $this->fakeTmdb();

        // The search tab is current here; without this the sticky bar never says where you are.
        $this->get('/search')
            ->assertOk()
            ->assertSee('aria-current="page"', escape: false);
    }

    public function test_the_page_leaves_room_for_the_fixed_bar(): void
    {
        $this->fakeTmdb();

        // Without this the footer sits underneath the bar and its last line is unreachable.
        $this->get('/')
            ->assertOk()
            ->assertSee('pb-tabbar', escape: false);
    }

    public function test_the_bar_is_on_every_page_not_just_the_search_one(): void
    {
        $this->fakeTmdb();

        foreach (['/', '/search', '/login'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('aria-label="Primary"', escape: false);
        }
    }
}
