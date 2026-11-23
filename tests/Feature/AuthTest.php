<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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

    /**
     * Fake a successful reCAPTCHA verification response.
     */
    private function fakeRecaptchaVerification(string $action = 'login'): void
    {
        Http::preventStrayRequests();

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'action' => $action,
                'score' => 0.9,
            ]),
        ]);
    }

    /**
     * Build a valid login payload.
     *
     * @return array{username: string, password: string, recaptcha_token: string}
     */
    private function loginPayload(string $username, string $password = 'Password123!'): array
    {
        return [
            'username' => $username,
            'password' => $password,
            'recaptcha_token' => 'test-recaptcha-token',
        ];
    }

    public function test_user_can_register_with_default_roles(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'username' => 'jane',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('message', 'Registration successful.')
            ->assertJsonPath('data.username', 'jane')
            ->assertJsonPath('meta', []);

        $user = User::query()->where('username', 'jane')->firstOrFail();

        $this->assertAuthenticatedAs($user);

        $this->assertEqualsCanonicalizing(
            ['perawat'],
            $user->roles()->pluck('slug')->all(),
        );

        $this->assertDatabaseHas('user_auth_logs', [
            'user_id' => $user->id,
        ]);
    }

    public function test_registration_requires_valid_data(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'The username field is required. (and 1 more error)')
            ->assertJsonPath('errors.username.0', 'The username field is required.')
            ->assertJsonPath('errors.password.0', 'The password field is required.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_username(): void
    {
        User::factory()->create(['username' => 'jane']);

        $response = $this->postJson('/api/auth/register', [
            'username' => 'jane',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('errors.username.0', 'The username has already been taken.');
    }

    public function test_user_can_login(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create(['password' => 'Password123!']);

        $this->withHeader('User-Agent', 'AuthTestAgent');

        $response = $this->postJson('/api/auth/login', $this->loginPayload($user->username));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged in successfully.')
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('user_auth_logs', [
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'AuthTestAgent',
        ]);
    }

    public function test_login_fails_when_recaptcha_action_does_not_match(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'action' => 'contact',
                'score' => 0.9,
            ]),
        ]);

        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', $this->loginPayload($user->username))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Our spam check did not pass. Please try again.')
            ->assertJsonStructure(['errors' => ['recaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_login_fails_when_recaptcha_score_is_below_minimum(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'action' => 'login',
                'score' => 0.1,
            ]),
        ]);

        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', $this->loginPayload($user->username))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Our spam check did not pass. Please try again.')
            ->assertJsonStructure(['errors' => ['recaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $this->fakeRecaptchaVerification();

        User::factory()->create(['username' => 'jane']);

        $response = $this->postJson(
            '/api/auth/login',
            $this->loginPayload('jane', 'wrong-password'),
        );

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Username atau password salah.')
            ->assertJsonPath('errors', []);

        $this->assertGuest('web');
        $this->assertDatabaseCount('user_auth_logs', 0);
    }

    public function test_account_is_locked_after_three_failed_login_attempts(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create([
            'username' => 'perawat',
            'password' => 'Password123!',
        ]);

        foreach (range(1, 2) as $attempt) {
            $this->postJson(
                '/api/auth/login',
                $this->loginPayload('perawat', 'wrong-password'),
            )->assertUnprocessable()
                ->assertJsonPath('message', 'Username atau password salah.');
        }

        $this->postJson(
            '/api/auth/login',
            $this->loginPayload('perawat', 'wrong-password'),
        )->assertStatus(423)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 423)
            ->assertJsonPath('message', 'Akun Anda terkunci karena terlalu banyak percobaan login.')
            ->assertJsonPath('errors.username.0', 'Akun Anda terkunci karena terlalu banyak percobaan login.');

        $this->assertTrue($user->refresh()->is_lock);
        $this->assertSame(3, $user->failed_login_attempts);

        $this->postJson(
            '/api/auth/login',
            $this->loginPayload('perawat'),
        )->assertStatus(423)
            ->assertJsonPath('message', 'Akun Anda terkunci karena terlalu banyak percobaan login.');

        $this->assertGuest('web');
        $this->assertDatabaseCount('user_auth_logs', 0);
    }

    public function test_successful_login_resets_failed_login_attempts(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create([
            'username' => 'jane',
            'password' => 'Password123!',
            'failed_login_attempts' => 2,
        ]);

        $this->postJson('/api/auth/login', $this->loginPayload('jane'))
            ->assertOk();

        $this->assertSame(0, $user->refresh()->failed_login_attempts);
    }

    public function test_login_requires_recaptcha_token(): void
    {
        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure(['errors' => ['recaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_login_fails_when_recaptcha_cannot_be_verified(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::failedConnection(),
        ]);

        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', $this->loginPayload($user->username))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'We could not verify the request. Please try again.')
            ->assertJsonStructure(['errors' => ['recaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_user_can_change_password_by_username(): void
    {
        $this->fakeRecaptchaVerification('change_password');

        $user = User::factory()->create([
            'username' => 'jane',
            'password' => 'Password123!',
            'failed_login_attempts' => 2,
        ]);

        $response = $this->postJson('/api/auth/change-password', [
            'username' => 'jane',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'recaptcha_token' => 'test-recaptcha-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Password changed successfully.')
            ->assertJsonPath('data', null);

        $user->refresh();

        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
        $this->assertSame(0, $user->failed_login_attempts);
    }

    public function test_change_password_requires_existing_username(): void
    {
        $this->fakeRecaptchaVerification('change_password');

        $this->postJson('/api/auth/change-password', [
            'username' => 'missing',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'recaptcha_token' => 'test-recaptcha-token',
        ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.username.0', 'The selected username is invalid.');
    }

    public function test_change_password_requires_matching_confirmation(): void
    {
        $this->fakeRecaptchaVerification('change_password');

        User::factory()->create(['username' => 'jane']);

        $this->postJson('/api/auth/change-password', [
            'username' => 'jane',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'DifferentPassword123!',
            'recaptcha_token' => 'test-recaptcha-token',
        ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.password.0', 'The password field confirmation does not match.');
    }

    public function test_change_password_requires_recaptcha_token(): void
    {
        User::factory()->create(['username' => 'jane']);

        $this->postJson('/api/auth/change-password', [
            'username' => 'jane',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure(['errors' => ['recaptcha_token']]);
    }

    public function test_user_can_logout(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', $this->loginPayload($user->username))->assertOk();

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
            Role::query()->where('name', RoleName::Dokter)->firstOrFail(),
        );

        $this->actingAs($user)
            ->getJson('/api/auth/current-user')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0.slug', 'dokter');
    }
}
