<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_pelanggan_baru_dapat_mendaftar(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pelanggan Baru',
            'no_hp' => '081234567890',
            'email' => 'baru@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
        $this->assertSame(User::ROLE_PELANGGAN, User::where('email', 'baru@example.com')->value('role'));
    }
}