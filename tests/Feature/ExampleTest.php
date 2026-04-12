<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_screen_from_home()
    {
        $response = $this->get(route('home'));

        $response->assertRedirect(route('login'));
    }
}
