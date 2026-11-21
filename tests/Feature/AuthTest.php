<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    private function fakeRecaptchaVerification(): void
    {
        Http::preventStrayRequests();

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'action' => 'login',
                'score' => 0.9,
            ]),
        ]);
    }

    /**
     * Build a valid login payload.
     *
     * @return array{email: string, password: string, recaptcha_token: string}
     */
    private function loginPayload(string $email, string $password = 'Password123!'): array
    {
        return [
            'email' => $email,
            'password' => $password,
            'recaptcha_token' => 'test-recaptcha-token',
        ];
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
            ->assertJsonPath('message', 'The name field is required. (and 2 more errors)')
            ->assertJsonPath('errors.name.0', 'The name field is required.')
            ->assertJsonPath('errors.email.0', 'The email field is required.')
            ->assertJsonPath('errors.password.0', 'The password field is required.');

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
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create(['password' => 'Password123!']);

        $response = $this->postJson('/api/auth/login', $this->loginPayload($user->email));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged in successfully.')
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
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

        $this->postJson('/api/auth/login', $this->loginPayload($user->email))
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

        $this->postJson('/api/auth/login', $this->loginPayload($user->email))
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

        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson(
            '/api/auth/login',
            $this->loginPayload('jane@example.com', 'wrong-password'),
        );

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Wrong Password')
            ->assertJsonPath('errors', []);

        $this->assertGuest('web');
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        $this->fakeRecaptchaVerification();

        User::factory()->create([
            'email' => 'jane@example.com',
            'password' => 'Password123!',
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->postJson(
                '/api/auth/login',
                $this->loginPayload('jane@example.com', 'wrong-password'),
            )->assertUnprocessable();
        }

        $response = $this->postJson(
            '/api/auth/login',
            $this->loginPayload('jane@example.com', 'wrong-password'),
        );

        $response->assertStatus(429)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 429);

        $this->assertMatchesRegularExpression(
            '/^Too many login attempts\. Please try again in \d+ seconds\.$/',
            $response->json('message'),
        );

        $this->assertSame(
            $response->json('message'),
            $response->json('errors.email.0'),
        );
    }

    public function test_login_requires_recaptcha_token(): void
    {
        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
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

        $this->postJson('/api/auth/login', $this->loginPayload($user->email))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'We could not verify the request. Please try again.')
            ->assertJsonStructure(['errors' => ['recaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_user_can_logout(): void
    {
        $this->fakeRecaptchaVerification();

        $user = User::factory()->create(['password' => 'Password123!']);

        $this->postJson('/api/auth/login', $this->loginPayload($user->email))->assertOk();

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
