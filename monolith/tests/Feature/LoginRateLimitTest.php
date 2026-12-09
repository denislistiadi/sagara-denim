<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\LoginRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'KataSandi#2026';

    private const INVALID_CREDENTIALS = 'Email atau kata sandi salah.';

    private const LOGIN_BLOCKED = 'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'login.max_failures_email' => 3,
            'login.max_failures_ip' => 20,
            'login.window_minutes' => 15,
            'login.block_minutes' => 15,
        ]);
    }

    public function test_email_scope_blocks_after_the_limit(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->attempt($user->email)->assertRedirect('/login');
        }

        $response = $this->attempt($user->email, self::PASSWORD);

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('errors.email', self::LOGIN_BLOCKED));

        $retryAfter = (int) $response->headers->get('Retry-After');
        $this->assertGreaterThan(0, $retryAfter);
        $this->assertLessThanOrEqual(15 * 60, $retryAfter);
        $this->assertGuest();
    }

    public function test_blocked_inertia_request_returns_a_valid_429_page(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->attempt($user->email)->assertRedirect('/login');
        }

        $response = $this->withHeaders(['X-Inertia' => 'true'])
            ->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => self::PASSWORD,
            ]);

        $response->assertStatus(429);
        $response->assertHeader('X-Inertia', 'true');
        $response->assertHeader('Retry-After');
        $response->assertJsonPath('component', 'Auth/Login');
        $response->assertJsonPath('props.errors.email', self::LOGIN_BLOCKED);
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
    }

    public function test_ip_scope_blocks_across_different_emails(): void
    {
        config([
            'login.max_failures_email' => 5,
            'login.max_failures_ip' => 2,
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);

        $this->attempt('pertama@sagara.co.id')->assertRedirect('/login');
        $this->attempt('kedua@sagara.co.id')->assertRedirect('/login');

        $response = $this->attempt('ketiga@sagara.co.id', self::PASSWORD);

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');

        $limiter = app(LoginRateLimiter::class);
        $ipRow = LoginAttempt::query()
            ->where('scope', 'ip')
            ->where('key_hash', $limiter->keyHash('203.0.113.10'))
            ->first();

        $this->assertNotNull($ipRow);
        $this->assertNotNull($ipRow->blocked_until);
        $this->assertGreaterThan(0, $ipRow->failures);
    }

    public function test_block_expires_after_the_configured_window(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->attempt($user->email)->assertRedirect('/login');
        }

        $this->attempt($user->email, self::PASSWORD)->assertStatus(429);

        $this->travel(16)->minutes();

        $response = $this->attempt($user->email, self::PASSWORD);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_resets_the_failure_counter(): void
    {
        $user = $this->makeUser();

        $this->attempt($user->email)->assertRedirect('/login');
        $this->attempt($user->email)->assertRedirect('/login');
        $this->attempt($user->email, self::PASSWORD)->assertRedirect('/');

        $this->post('/logout')->assertRedirect('/login');

        $this->attempt($user->email)->assertRedirect('/login');
        $this->attempt($user->email)->assertRedirect('/login');
        $this->attempt($user->email, self::PASSWORD)->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_clears_both_rate_limit_scopes(): void
    {
        $user = $this->makeUser();

        $this->attempt($user->email)->assertRedirect('/login');
        $this->assertDatabaseCount('login_attempts', 2);

        $this->attempt($user->email, self::PASSWORD)->assertRedirect('/');
        $this->assertDatabaseCount('login_attempts', 0);
        $this->assertAuthenticatedAs($user);
    }

    public function test_unlock_login_command_clears_email_block(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->attempt($user->email)->assertRedirect('/login');
        }

        $this->attempt($user->email, self::PASSWORD)->assertStatus(429);

        $this->artisan('sagara:unlock-login', ['--email' => $user->email])
            ->expectsOutputToContain('OK:')
            ->assertSuccessful();

        $this->assertDatabaseMissing('login_attempts', [
            'scope' => 'email',
            'key_hash' => app(LoginRateLimiter::class)->keyHash(
                Str::lower($user->email),
            ),
        ]);

        $this->attempt($user->email, self::PASSWORD)->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_unlock_login_command_clears_ip_block(): void
    {
        config([
            'login.max_failures_email' => 5,
            'login.max_failures_ip' => 2,
        ]);

        $user = $this->makeUser();
        $limiter = app(LoginRateLimiter::class);
        $ipHash = $limiter->keyHash('203.0.113.10');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);

        $this->attempt('pertama@sagara.co.id')->assertRedirect('/login');
        $this->attempt('kedua@sagara.co.id')->assertRedirect('/login');
        $this->attempt($user->email, self::PASSWORD)->assertStatus(429);

        $this->assertDatabaseHas('login_attempts', [
            'scope' => 'ip',
            'key_hash' => $ipHash,
        ]);

        $this->artisan('sagara:unlock-login', ['--ip' => '203.0.113.10'])
            ->expectsOutputToContain('OK:')
            ->assertSuccessful();

        $this->assertDatabaseMissing('login_attempts', [
            'scope' => 'ip',
            'key_hash' => $ipHash,
        ]);
        $this->assertDatabaseHas('login_attempts', [
            'scope' => 'email',
            'key_hash' => $limiter->keyHash('pertama@sagara.co.id'),
        ]);

        $this->attempt($user->email, self::PASSWORD)->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_unlock_login_command_clears_all_state(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->attempt($user->email)->assertRedirect('/login');
        }

        $this->assertGreaterThan(0, LoginAttempt::query()->count());

        $this->artisan('sagara:unlock-login', ['--all' => true])
            ->expectsOutputToContain('OK:')
            ->assertSuccessful();

        $this->assertDatabaseCount('login_attempts', 0);

        $this->attempt($user->email, self::PASSWORD)->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_unlock_login_command_requires_a_scope(): void
    {
        $this->artisan('sagara:unlock-login')->assertFailed();
    }

    public function test_unlock_login_command_rejects_conflicting_scopes(): void
    {
        $this->artisan('sagara:unlock-login', [
            '--email' => 'admin@sagara.co.id',
            '--all' => true,
        ])->assertFailed();
    }

    public function test_failure_keys_are_hashed_instead_of_stored_raw(): void
    {
        $user = $this->makeUser();

        $this->attempt($user->email)->assertRedirect('/login');

        $rows = LoginAttempt::query()->get();

        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $row->key_hash);
        }

        $limiter = app(LoginRateLimiter::class);

        $this->assertDatabaseHas('login_attempts', [
            'scope' => 'email',
            'key_hash' => $limiter->keyHash(Str::lower($user->email)),
        ]);
        $this->assertDatabaseHas('login_attempts', [
            'scope' => 'ip',
            'key_hash' => $limiter->keyHash('127.0.0.1'),
        ]);
        $this->assertDatabaseMissing('login_attempts', ['key_hash' => $user->email]);
        $this->assertDatabaseMissing('login_attempts', ['key_hash' => '127.0.0.1']);
    }

    public function test_invalid_credentials_use_the_generic_message(): void
    {
        $user = $this->makeUser();

        $this->attempt($user->email)
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => self::INVALID_CREDENTIALS]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin@sagara.co.id',
            'password' => self::PASSWORD,
        ], $attributes));
    }

    private function attempt(
        string $email,
        string $password = 'KataSandiSalah#1',
    ): TestResponse {
        return $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }
}
