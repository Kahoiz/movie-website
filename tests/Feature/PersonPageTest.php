<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonPageTest extends TestCase
{
    private function fakePerson(): void
    {
        Http::fake([
            '*/person/287*' => Http::response([
                'id' => 287,
                'name' => 'Brad Pitt',
                'profile_path' => '/bp.jpg',
                'known_for_department' => 'Acting',
                'birthday' => '1963-12-18',
                'place_of_birth' => 'Shawnee, Oklahoma, USA',
                'combined_credits' => [
                    'cast' => [
                        ['id' => 550, 'title' => 'Fight Club', 'media_type' => 'movie', 'character' => 'Tyler Durden', 'poster_path' => '/fc.jpg', 'popularity' => 90],
                        ['id' => 1399, 'name' => 'Game of Thrones', 'media_type' => 'tv', 'character' => 'Extra', 'poster_path' => '/got.jpg', 'popularity' => 70],
                    ],
                    'crew' => [
                        ['id' => 807, 'title' => 'Se7en', 'media_type' => 'movie', 'job' => 'Producer', 'poster_path' => '/se.jpg', 'popularity' => 60],
                    ],
                ],
            ], 200),
        ]);
    }

    public function test_it_shows_the_person_and_their_credits(): void
    {
        $this->fakePerson();

        $this->get('/person/287')
            ->assertOk()
            ->assertSee('Brad Pitt')
            ->assertSee('Acting')
            ->assertSee('Fight Club')
            ->assertSee('Game of Thrones')
            ->assertSee('Se7en');
    }

    public function test_it_shows_their_age_and_birth_country(): void
    {
        $this->fakePerson();

        // The arithmetic itself is covered in PersonDetailTest; this only asserts it reaches the page.
        $this->get('/person/287')
            ->assertOk()
            ->assertSee('Born in')
            ->assertSee('USA')
            ->assertSee('years old');
    }

    public function test_credits_are_split_into_acting_and_crew(): void
    {
        $this->fakePerson();

        $this->get('/person/287')
            ->assertOk()
            ->assertSeeInOrder(['Acting', 'Fight Club', 'Crew', 'Se7en']);
    }

    public function test_credits_link_back_to_their_titles(): void
    {
        $this->fakePerson();

        $this->get('/person/287')
            ->assertOk()
            ->assertSee('/movie/550', escape: false)
            ->assertSee('/series/1399', escape: false);
    }

    public function test_cameos_get_their_own_section_below_the_real_roles(): void
    {
        Http::fake([
            '*/person/287*' => Http::response([
                'id' => 287,
                'name' => 'Brad Pitt',
                'combined_credits' => [
                    'cast' => [
                        ['id' => 1, 'name' => 'Friends', 'media_type' => 'tv', 'genre_ids' => [35], 'character' => 'Will', 'episode_count' => 1, 'poster_path' => '/f.jpg', 'popularity' => 99],
                        ['id' => 550, 'title' => 'Fight Club', 'media_type' => 'movie', 'character' => 'Tyler Durden', 'poster_path' => '/fc.jpg', 'popularity' => 50],
                    ],
                    'crew' => [],
                ],
            ], 200),
        ]);

        // Friends is the more popular title, so without the split it would lead the Acting section.
        $this->get('/person/287')
            ->assertOk()
            ->assertSeeInOrder(['Acting', 'Fight Club', 'Cameos &amp; guest spots', 'Friends'], escape: false);
    }

    public function test_it_redirects_to_the_frontpage_for_an_unknown_person(): void
    {
        Http::fake(['*/person/999999*' => Http::response(['status_code' => 34], 404)]);

        $this->get('/person/999999')->assertRedirect(url('/'));
    }

    public function test_it_404s_for_a_non_numeric_id(): void
    {
        $this->get('/person/not-a-number')->assertNotFound();
    }

    public function test_cast_cards_on_a_title_link_to_the_person(): void
    {
        Http::fake([
            '*/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'Fight Club',
                'release_date' => '1999-10-15',
                'genres' => [],
                'credits' => [
                    'cast' => [['id' => 287, 'name' => 'Brad Pitt', 'character' => 'Tyler Durden', 'profile_path' => '/bp.jpg']],
                    'crew' => [['id' => 7467, 'name' => 'David Fincher', 'job' => 'Director']],
                ],
                'videos' => ['results' => []],
            ], 200),
        ]);

        $this->get('/movie/550')
            ->assertOk()
            ->assertSee('/person/287', escape: false)
            ->assertSee('/person/7467', escape: false);
    }
}
