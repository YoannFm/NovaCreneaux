<?php

namespace Tests\Feature\Auth;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        Setting::updateOrCreate(['key' => 'registration_open'], ['value' => '1']);

        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Setting::updateOrCreate(['key' => 'registration_open'], ['value' => '1']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));
    }

    public function test_closed_registration_sends_to_the_login_page_instead_of_showing_a_refused_form(): void
    {
        Setting::updateOrCreate(['key' => 'registration_open'], ['value' => '0']);

        $this->get('/register')->assertRedirect(route('login'))->assertSessionHas('error', 'Les inscriptions sont fermées.');
        $this->followingRedirects()->get('/register')->assertSee('Les inscriptions sont fermées.');
        $this->post('/register', ['name' => 'Test', 'email' => 'test@example.com', 'password' => 'password', 'password_confirmation' => 'password'])->assertForbidden();
        $this->assertGuest();
    }
}
