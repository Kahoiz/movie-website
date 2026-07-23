<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TestRouteTest extends TestCase
{
    public function test_it_displays_the_test_page(): void
    {
        $response = $this->get('/test');

        $response->assertStatus(200);
        $response->assertSee('TMDB Integration Test');
    }

    public function test_it_submits_the_authentication_test_form(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/authentication*' => Http::response([
                'success' => true,
                'status_code' => 1,
                'status_message' => 'Success.',
            ], 200),
        ]);

        $response = $this->post('/test');

        $response->assertRedirect('/test');
        $response->assertSessionHas('result', [
            'successful' => true,
            'status' => 200,
            'json' => [
                'success' => true,
                'status_code' => 1,
                'status_message' => 'Success.',
            ],
        ]);
    }
}
