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

        $user = User::query()->where('user_name', 'jane')->firstOrFail();

        $this->assertAuthenticatedAs($user);

        $this->assertEqualsCanonicalizing(
            ['perawat'],
            $user->roles()->pluck('slug')->all(),
        );

        $this->assertDatabaseHas('rs_log_login', [
            'username' => 'jane',
            'ip_address' => '127.0.0.1',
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

        $this->assertDatabaseCount('rs_user', 0);
    }

    public function test_registration_rejects_duplicate_username(): void
    {
        User::factory()->create(['user_name' => 'jane']);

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
        $user->roles()->attach(Role::query()->where('slug', RoleName::Dokter->value)->firstOrFail());

        $this->withHeader('User-Agent', 'AuthTestAgent');

        $response = $this->postJson('/api/auth/login', $this->loginPayload($user->user_name));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged in successfully.')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0.slug', RoleName::Dokter->value);

        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('rs_log_login', [
            'username' => $user->user_name,
            'ip_address' => '127.0.0.1',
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

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_name))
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

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_name))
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

        User::factory()->create(['user_name' => 'jane']);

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
        $this->assertDatabaseCount('rs_log_login', 0);
    }

    public function test_invalid_login_message_does_not_reveal_username_or_password(): void
    {
        $this->fakeRecaptchaVerification();

        User::factory()->create([
            'user_name' => 'jane',
            'password' => 'Password123!',
        ]);

        $unknownUsername = $this->postJson(
            '/api/auth/login',
            $this->loginPayload('missing', 'Password123!'),
        );

        $wrongPassword = $this->postJson(
            '/api/auth/login',
            $this->loginPayload('jane', 'wrong-password'),
        );

        $unknownUsername->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Username atau password salah.');

        $wrongPassword->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Username atau password salah.');

        $this->assertSame($unknownUsername->json('message'), $wrongPassword->json('message'));
        $this->assertGuest('web');
    }

    public function test_account_is_locked_after_three_failed_login_attempts(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'perawat',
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

        $this->assertSame('1', $user->refresh()->lock_status);

        $this->postJson(
            '/api/auth/login',
            $this->loginPayload('perawat'),
        )->assertStatus(423)
            ->assertJsonPath('message', 'Akun Anda terkunci karena terlalu banyak percobaan login.');

        $this->assertGuest('web');
        $this->assertDatabaseCount('rs_log_login', 0);
    }

    public function test_successful_login_marks_the_user_as_logged_in(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'jane',
            'password' => 'Password123!',
        ]);

        $this->postJson('/api/auth/login', $this->loginPayload('jane'))
            ->assertOk();

        $user->refresh();

        $this->assertSame('1', $user->login_status);
        $this->assertNotNull($user->last_login);
    }

    public function test_login_requires_recaptcha_token(): void
    {
        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', [
            'username' => $user->user_name,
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

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_name))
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
            'user_name' => 'jane',
            'password' => 'Password123!',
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
        $this->assertNotNull($user->password_date);
        $this->assertSame('0', $user->lock_status);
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

        User::factory()->create(['user_name' => 'jane']);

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
        User::factory()->create(['user_name' => 'jane']);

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

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_name))->assertOk();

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
