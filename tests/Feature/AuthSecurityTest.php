<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_security_headers_and_unchecked_remember_me(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertDontSee('id="rememberMe" checked', false);
    }

    public function test_logout_requires_post_and_invalidates_session(): void
    {
        $user = User::factory()->create(['role' => 'official']);

        $this->actingAs($user)->get('/logout')->assertStatus(405);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_dashboard_routes_are_protected_by_auth_middleware(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/dashboard/events')->assertRedirect('/login');
        $this->get('/dashboard/export-csv')->assertRedirect('/login');
    }

    public function test_login_rate_limiter_normalizes_phone_variants(): void
    {
        User::factory()->create([
            'email' => 'official@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('Password123'),
            'role' => 'official',
        ]);

        $variants = [
            '081234567890',
            '6281234567890',
            '+62 812-3456-7890',
            '0812-3456-7890',
            '62 812 3456 7890',
        ];

        foreach ($variants as $phone) {
            $this->post('/login', [
                'email' => $phone,
                'password' => 'WrongPass1',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt with yet another formatting variant must be rate-limited
        $response = $this->post('/login', [
            'email' => '081234567890',
            'password' => 'Password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login gagal',
            session('errors')->first('email')
        );
    }

    public function test_phone_login_succeeds_with_normalized_number(): void
    {
        RateLimiter::clear('login:081299887766|127.0.0.1');
        RateLimiter::clear('login-ip:127.0.0.1');

        User::factory()->create([
            'email' => 'phoneuser@example.com',
            'phone' => '0812-9988-7766',
            'password' => Hash::make('Password123'),
            'role' => 'official',
        ]);

        $this->post('/login', [
            'email' => '+62 812 9988 7766',
            'password' => 'Password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_forgot_password_does_not_enumerate_emails(): void
    {
        $response = $this->post('/lupa-kata-sandi', [
            'email' => 'tidak-terdaftar@example.com',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('reset_status');
    }

    public function test_password_change_rotates_remember_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPass123'),
            'remember_token' => 'initial_remember_token_12345',
            'role' => 'official',
        ]);

        $this->actingAs($user)
            ->patch('/dashboard/password', [
                'current_password' => 'OldPass123',
                'new_password' => 'NewPass456',
                'new_password_confirmation' => 'NewPass456',
            ])
            ->assertRedirect('/dashboard');

        $fresh = $user->fresh();
        $this->assertNotSame('initial_remember_token_12345', $fresh->remember_token);
        $this->assertTrue(Hash::check('NewPass456', $fresh->password));
    }

    public function test_register_requires_letters_and_numbers_in_password(): void
    {
        $this->post('/register', [
            'name' => 'Official Test',
            'contingent' => 'Kontingen Test',
            'phone' => '081234567891',
            'email' => 'new-official@example.com',
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
        ])->assertSessionHasErrors('password');

        $this->post('/register', [
            'name' => 'Official Test',
            'contingent' => 'Kontingen Test',
            'phone' => '081234567891',
            'email' => 'new-official@example.com',
            'password' => 'Abcdef12',
            'password_confirmation' => 'Abcdef12',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }
}
