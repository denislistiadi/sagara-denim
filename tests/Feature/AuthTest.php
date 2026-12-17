<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SessionRevoker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'KataSandi#2026';

    private const INVALID_CREDENTIALS = 'Email atau kata sandi salah.';

    public function test_guest_can_see_the_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('auth.user', null));
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/');
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = $this->makeUser(['email' => 'admin@sagara.co.id']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $user = $this->makeUser();

        $this->withSession([]);
        $previousId = $this->app['session']->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect('/');

        $this->assertNotSame($previousId, $this->app['session']->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_email_lookup_is_case_insensitive(): void
    {
        $user = $this->makeUser(['email' => 'admin@sagara.co.id']);

        $this->post('/login', [
            'email' => '  ADMIN@Sagara.CO.ID ',
            'password' => self::PASSWORD,
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirects_to_intended_url(): void
    {
        $user = $this->makeUser();

        $this->withSession(['url.intended' => '/design-system'])
            ->post('/login', [
                'email' => $user->email,
                'password' => self::PASSWORD,
            ])
            ->assertRedirect('/design-system');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_wrong_password_with_generic_message(): void
    {
        $user = $this->makeUser();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'KataSandiSalah#1',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => self::INVALID_CREDENTIALS]);
        $this->assertGuest();
    }

    public function test_unknown_email_is_rejected_with_generic_message(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'tidak-terdaftar@sagara.co.id',
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => self::INVALID_CREDENTIALS]);
        $this->assertGuest();
    }

    public function test_inactive_user_is_rejected_with_generic_message(): void
    {
        $user = $this->makeUser(['is_active' => false]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => self::INVALID_CREDENTIALS]);
        $this->assertGuest();
    }

    public function test_login_validates_email_and_password(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'bukan-email',
            'password' => '123',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/design-system')->assertRedirect('/login');
        $this->get('/design-system/fondasi')->assertRedirect('/login');
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);
        $this->withSession(['probe' => 'nilai-sesi']);
        $previousToken = $this->app['session']->token();

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $response->assertSessionHas('success', 'Logout berhasil.');
        $response->assertSessionMissing('probe');
        $this->assertNotSame($previousToken, $this->app['session']->token());
        $this->assertGuest();
    }

    public function test_inactive_user_is_logged_out_mid_session(): void
    {
        $user = $this->makeUser();

        DB::table('sessions')->insert([
            'id' => 'sess-inactive-web',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'payload',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->withSession([]);
        Auth::login($user);
        Auth::forgetGuards();

        User::query()->whereKey($user->id)->update(['is_active' => false]);

        $response = $this->get('/');

        $response->assertRedirect('/login');
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-inactive-web']);
        $this->assertGuest();
    }

    public function test_inactive_user_receives_401_for_json_requests(): void
    {
        $user = $this->makeUser();

        DB::table('sessions')->insert([
            'id' => 'sess-inactive-json',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'payload',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->withSession([]);
        Auth::login($user);
        Auth::forgetGuards();

        User::query()->whereKey($user->id)->update(['is_active' => false]);

        $response = $this->get('/', ['Accept' => 'application/json']);

        $response->assertStatus(401);
        $response->assertJson([
            'message' => 'Sesi tidak valid atau sudah berakhir.',
        ]);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-inactive-json']);
        $this->assertGuest();
    }

    public function test_role_middleware_allows_authorized_role(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/_test/admin-only', fn () => 'admin-ok');

        $admin = $this->makeUser(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get('/_test/admin-only')
            ->assertOk()
            ->assertSee('admin-ok');
    }

    public function test_role_middleware_rejects_unauthorized_role(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/_test/admin-only', fn () => 'admin-ok');

        $operator = $this->makeUser(['role' => UserRole::Operator]);

        $response = $this->actingAs($operator)->get('/_test/admin-only');

        $response->assertForbidden();
        $response->assertSee('Anda tidak memiliki akses ke sumber daya ini.');

        $json = $this->actingAs($operator)
            ->get('/_test/admin-only', ['Accept' => 'application/json']);

        $json->assertForbidden();
        $json->assertJson([
            'message' => 'Anda tidak memiliki akses ke sumber daya ini.',
        ]);
    }

    public function test_role_middleware_accepts_multiple_roles(): void
    {
        Route::middleware(['web', 'auth', 'role:admin,operator'])
            ->get('/_test/operator-allowed', fn () => 'allowed');

        $operator = $this->makeUser(['role' => UserRole::Operator]);

        $this->actingAs($operator)
            ->get('/_test/operator-allowed')
            ->assertOk()
            ->assertSee('allowed');
    }

    public function test_inertia_shares_only_safe_user_fields(): void
    {
        $user = $this->makeUser([
            'name' => 'Operator Satu',
            'email' => 'operator@sagara.co.id',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.id', $user->id)
                ->where('auth.user.name', 'Operator Satu')
                ->where('auth.user.email', 'operator@sagara.co.id')
                ->where('auth.user.role', 'operator')
                ->where('auth.user.is_active', true)
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token'));
    }

    public function test_session_revoker_removes_all_sessions_for_a_user(): void
    {
        $first = $this->makeUser(['email' => 'first@sagara.co.id']);
        $second = $this->makeUser(['email' => 'second@sagara.co.id']);

        foreach (['sess-first-1', 'sess-first-2'] as $id) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $first->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'phpunit',
                'payload' => 'payload',
                'last_activity' => now()->getTimestamp(),
            ]);
        }

        DB::table('sessions')->insert([
            'id' => 'sess-second-1',
            'user_id' => $second->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'payload',
            'last_activity' => now()->getTimestamp(),
        ]);

        $removed = app(SessionRevoker::class)->revokeForUser($first->id);

        $this->assertSame(2, $removed);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-first-1']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-first-2']);
        $this->assertDatabaseHas('sessions', ['id' => 'sess-second-1']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'operator@sagara.co.id',
            'password' => self::PASSWORD,
        ], $attributes));
    }
}
