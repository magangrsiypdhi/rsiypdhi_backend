<?php

namespace Tests\Feature;

use App\Enums\GroupName;
use App\Models\RsHistoryPassword;
use App\Models\User;
use Database\Seeders\GroupSeeder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const SDMWS_ENCRYPT_URL = '192.168.1.225:8072/sdmws/webservice/encrypt';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GroupSeeder::class);

        config(['sanctum.stateful' => ['localhost:5173']]);

        $this->withHeader('Origin', 'http://localhost:5173');
    }

    /**
     * Fake a successful SDMWS password encryption response.
     */
    private function fakeSdmwsEncryption(): void
    {
        Http::preventStrayRequests();

        Http::fake([
            self::SDMWS_ENCRYPT_URL => fn (ClientRequest $request) => $this->sdmwsResponse($request),
        ]);
    }

    /**
     * Fake successful hCaptcha and SDMWS responses.
     */
    private function fakeHCaptchaVerification(): void
    {
        Http::preventStrayRequests();

        Http::fake([
            'api.hcaptcha.com/siteverify' => Http::response([
                'success' => true,
            ]),
            self::SDMWS_ENCRYPT_URL => fn (ClientRequest $request) => $this->sdmwsResponse($request),
        ]);
    }

    /**
     * Build the fake SDMWS response for a password encryption request.
     */
    private function sdmwsResponse(ClientRequest $request): PromiseInterface
    {
        $value = (string) ($request->data()['value'] ?? '');

        return Http::response([
            'metadata' => [
                'code' => 200,
                'message' => 'Berhasil encrypt text',
                'data' => hash('sha256', $value),
            ],
        ]);
    }

    /**
     * Build a valid login payload.
     *
     * @return array{user_id: string, password: string, hcaptcha_token: string}
     */
    private function loginPayload(string $userId, string $password = 'Password123!'): array
    {
        return [
            'user_id' => $userId,
            'password' => $password,
            'hcaptcha_token' => 'test-hcaptcha-token',
        ];
    }

    public function test_user_can_register_with_default_group(): void
    {
        $this->fakeSdmwsEncryption();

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

        $this->assertSame(GroupName::Perawat->value, $user->group_id);

        $this->assertSame(hash('sha256', 'Password123!'), $user->password);
        $this->assertNull($user->md5);

        $this->assertDatabaseHas('rs_history_password', [
            'user_id' => $user->user_id,
            'password' => hash('sha256', 'Password123!'),
        ]);

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), self::SDMWS_ENCRYPT_URL)
            && $request['value'] === 'Password123!');

        $this->assertDatabaseHas('rs_log_login', [
            'username' => $user->user_id,
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_registration_fails_when_password_encryption_is_unavailable(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::SDMWS_ENCRYPT_URL => Http::failedConnection(),
        ]);

        $this->postJson('/api/auth/register', [
            'username' => 'jane',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Layanan enkripsi password sedang tidak tersedia.');

        $this->assertDatabaseCount('rs_user', 0);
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
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'group_id' => GroupName::Dokter->value,
            'password' => Hash::make('Password123!'),
        ]);

        $this->withHeader('User-Agent', 'AuthTestAgent');

        $response = $this->postJson('/api/auth/login', $this->loginPayload($user->user_id));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged in successfully.')
            ->assertJsonPath('data.id', $user->user_id)
            ->assertJsonPath('data.roles.0.slug', GroupName::Dokter->value);

        $this->assertAuthenticatedAs($user);

        $user->refresh();

        $this->assertSame(hash('sha256', 'Password123!'), $user->password);
        $this->assertNull($user->md5);

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), self::SDMWS_ENCRYPT_URL)
            && $request['value'] === 'Password123!');

        $this->assertDatabaseHas('rs_log_login', [
            'username' => $user->user_id,
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_user_can_login_with_legacy_md5_password(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'password' => md5('Password123!'),
            'md5' => null,
        ]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id))
            ->assertOk()
            ->assertJsonPath('data.id', $user->user_id);

        $this->assertAuthenticatedAs($user);

        $this->assertSame(hash('sha256', 'Password123!'), $user->refresh()->password);
    }

    public function test_user_can_login_with_sdmws_password_hash(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'password' => hash('sha256', 'Password123!'),
            'md5' => null,
        ]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id))
            ->assertOk()
            ->assertJsonPath('data.id', $user->user_id);

        $this->assertAuthenticatedAs($user);

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), self::SDMWS_ENCRYPT_URL)
            && $request['value'] === 'Password123!');
    }

    public function test_user_with_sdmws_password_hash_cannot_login_with_wrong_password(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'password' => hash('sha256', 'Password123!'),
            'md5' => null,
        ]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id, 'wrong-password'))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'User ID atau password salah.');

        $this->assertGuest('web');
    }

    public function test_login_fails_when_hcaptcha_is_rejected(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.hcaptcha.com/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Our spam check did not pass. Please try again.')
            ->assertJsonStructure(['errors' => ['hcaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create(['user_name' => 'jane']);

        $response = $this->postJson(
            '/api/auth/login',
            $this->loginPayload($user->user_id, 'wrong-password'),
        );

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'User ID atau password salah.')
            ->assertJsonPath('errors', []);

        $this->assertGuest('web');
        $this->assertDatabaseCount('rs_log_login', 0);
    }

    public function test_invalid_login_message_does_not_reveal_username_or_password(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'jane',
            'password' => Hash::make('Password123!'),
        ]);

        $unknownUser = $this->postJson(
            '/api/auth/login',
            $this->loginPayload('missing', 'Password123!'),
        );

        $wrongPassword = $this->postJson(
            '/api/auth/login',
            $this->loginPayload($user->user_id, 'wrong-password'),
        );

        $unknownUser->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'User ID atau password salah.');

        $wrongPassword->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'User ID atau password salah.');

        $this->assertSame($unknownUser->json('message'), $wrongPassword->json('message'));
        $this->assertGuest('web');
    }

    public function test_account_is_locked_after_three_failed_login_attempts(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'perawat',
            'password' => Hash::make('Password123!'),
        ]);

        foreach (range(1, 2) as $attempt) {
            $this->postJson(
                '/api/auth/login',
                $this->loginPayload($user->user_id, 'wrong-password'),
            )->assertUnprocessable()
                ->assertJsonPath('message', 'User ID atau password salah.');
        }

        $this->postJson(
            '/api/auth/login',
            $this->loginPayload($user->user_id, 'wrong-password'),
        )->assertStatus(423)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 423)
            ->assertJsonPath('message', 'Akun Anda terkunci karena terlalu banyak percobaan login.')
            ->assertJsonPath('errors.user_id.0', 'Akun Anda terkunci karena terlalu banyak percobaan login.');

        $this->assertSame('1', $user->refresh()->lock_status);

        $this->postJson(
            '/api/auth/login',
            $this->loginPayload($user->user_id),
        )->assertStatus(423)
            ->assertJsonPath('message', 'Akun Anda terkunci karena terlalu banyak percobaan login.');

        $this->assertGuest('web');
        $this->assertDatabaseCount('rs_log_login', 0);
    }

    public function test_successful_login_marks_the_user_as_logged_in(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'jane',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id))
            ->assertOk();

        $user->refresh();

        $this->assertSame('1', $user->login_status);
        $this->assertNotNull($user->last_login);
    }

    public function test_login_requires_user_id_instead_of_username(): void
    {
        $this->fakeHCaptchaVerification();

        $this->postJson('/api/auth/login', [
            'username' => 'jane',
            'password' => 'Password123!',
            'hcaptcha_token' => 'test-hcaptcha-token',
        ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure(['errors' => ['user_id']]);

        $this->assertGuest('web');
    }

    public function test_login_requires_hcaptcha_token(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $this->postJson('/api/auth/login', [
            'user_id' => $user->user_id,
            'password' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure(['errors' => ['hcaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_login_skips_hcaptcha_when_login_with_chaptcha_is_enabled(): void
    {
        config(['services.hcaptcha.skip_login_captcha' => true]);

        Http::preventStrayRequests();
        Http::fake([
            self::SDMWS_ENCRYPT_URL => fn (ClientRequest $request) => $this->sdmwsResponse($request),
        ]);

        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $this->postJson('/api/auth/login', [
            'user_id' => $user->user_id,
            'password' => 'Password123!',
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.id', $user->user_id);

        $this->assertAuthenticatedAs($user);

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), self::SDMWS_ENCRYPT_URL)
            && $request['value'] === 'Password123!');
    }

    public function test_login_fails_when_hcaptcha_cannot_be_verified(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.hcaptcha.com/siteverify' => Http::failedConnection(),
        ]);

        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id))
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'We could not verify the request. Please try again.')
            ->assertJsonStructure(['errors' => ['hcaptcha_token']]);

        $this->assertGuest('web');
    }

    public function test_change_own_password_requires_matching_confirmation(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'password' => hash('sha256', 'OldPassword123!'),
            'md5' => null,
        ]);

        $this->actingAs($user)
            ->postJson('/api/auth/ganti_password', [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'DifferentPassword123!',
                'hcaptcha_token' => 'test-hcaptcha-token',
            ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.password.0', 'The password field confirmation does not match.');
    }

    public function test_change_own_password_requires_hcaptcha_token(): void
    {
        $user = User::factory()->create([
            'password' => hash('sha256', 'OldPassword123!'),
            'md5' => null,
        ]);

        $this->actingAs($user)
            ->postJson('/api/auth/ganti_password', [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure(['errors' => ['hcaptcha_token']]);
    }

    public function test_guest_cannot_change_own_password(): void
    {
        $this->postJson('/api/auth/ganti_password', [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'hcaptcha_token' => 'test-hcaptcha-token',
        ])->assertUnauthorized()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 401);
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'jane',
            'password' => hash('sha256', 'OldPassword123!'),
            'md5' => null,
        ]);

        RsHistoryPassword::create([
            'user_id' => $user->user_id,
            'password' => hash('sha256', 'OldPassword123!'),
            'modidate' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/auth/ganti_password', [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
                'hcaptcha_token' => 'test-hcaptcha-token',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Password changed successfully.');

        $user->refresh();

        $this->assertSame(hash('sha256', 'NewPassword123!'), $user->password);
        $this->assertNull($user->md5);

        $this->assertDatabaseHas('rs_history_password', [
            'user_id' => $user->user_id,
            'password' => hash('sha256', 'NewPassword123!'),
        ]);
    }

    public function test_authenticated_user_cannot_reuse_a_previous_password(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create([
            'user_name' => 'jane',
            'password' => hash('sha256', 'OldPassword123!'),
            'md5' => null,
        ]);

        RsHistoryPassword::create([
            'user_id' => $user->user_id,
            'password' => hash('sha256', 'OldPassword123!'),
            'modidate' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/auth/ganti_password', [
                'password' => 'OldPassword123!',
                'password_confirmation' => 'OldPassword123!',
                'hcaptcha_token' => 'test-hcaptcha-token',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Password baru tidak boleh sama dengan password sebelumnya.')
            ->assertJsonPath('errors.password.0', 'Password baru tidak boleh sama dengan password sebelumnya.');

        $this->assertSame(hash('sha256', 'OldPassword123!'), $user->refresh()->password);
    }

    public function test_guest_cannot_logout(): void
    {
        $this->postJson('/api/auth/logout')
            ->assertUnauthorized()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_user_can_logout(): void
    {
        $this->fakeHCaptchaVerification();

        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $this->postJson('/api/auth/login', $this->loginPayload($user->user_id))->assertOk();

        $this->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Logged out successfully.')
            ->assertJsonPath('data', null);

        $this->assertGuest('web');

        // Simulate a fresh request: the in-process Sanctum guard caches the user.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/auth/current_user')->assertUnauthorized()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 401);
    }

    public function test_guest_cannot_access_user_endpoint(): void
    {
        $this->getJson('/api/auth/current_user')
            ->assertUnauthorized()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 401)
            ->assertJsonPath('message', 'Unauthenticated.')
            ->assertJsonPath('errors', []);
    }

    public function test_authenticated_user_can_access_current_user_endpoint(): void
    {
        $user = User::factory()->create([
            'group_id' => GroupName::Dokter->value,
        ]);

        $this->actingAs($user)
            ->getJson('/api/auth/current_user')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.user_name', $user->user_name)
            ->assertJsonPath('data.groups.0.id', GroupName::Dokter->value)
            ->assertJsonPath('data.groups.0.name', 'Dokter');
    }

    public function test_authenticated_user_without_group_has_empty_groups(): void
    {
        $user = User::factory()->create(['group_id' => null]);

        $this->actingAs($user)
            ->getJson('/api/auth/current_user')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.groups', []);
    }
}
