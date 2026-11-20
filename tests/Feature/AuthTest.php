<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        config(['sanctum.stateful' => ['localhost:5173']]);

        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_user_can_register_with_default_roles(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('message', 'Registration successful.')
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('meta', []);

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);

        $this->assertEqualsCanonicalizing(
            ['user', 'patient'],
            $user->roles()->pluck('slug')->all(),
        );
    }

    public function test_registration_requires_valid_data(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure([
                'ok',
                'status_code',
                'message',
                'errors' => ['name', 'email', 'password'],
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('errors.email.0', 'The email has already been taken.');
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create(['password' => 'Password123!']);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged in successfully.')
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Wrong Password')
            ->assertJsonPath('errors', []);

        $this->assertGuest('web');
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        User::factory()->create([
            'email' => 'jane@example.com',
            'password' => 'Password123!',
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/auth/login', [
                'email' => 'jane@example.com',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 429)
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertOk();

        $this->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged out successfully.')
            ->assertJsonPath('data', null);

        $this->assertGuest('web');

        // Simulate a fresh request: the in-process Sanctum guard caches the user.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/auth/current-user')->assertUnauthorized()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 401);
    }

    public function test_guest_cannot_access_user_endpoint(): void
    {
        $this->getJson('/api/auth/current-user')
            ->assertUnauthorized()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 401)
            ->assertJsonPath('message', 'Unauthenticated.')
            ->assertJsonPath('errors', []);
    }

    public function test_authenticated_user_can_access_current_user_endpoint(): void
    {
        $user = User::factory()->create();

        $user->roles()->attach(
            Role::query()->where('name', RoleName::Doctor)->firstOrFail(),
        );

        $this->actingAs($user)
            ->getJson('/api/auth/current-user')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0.slug', 'doctor');
    }
}
