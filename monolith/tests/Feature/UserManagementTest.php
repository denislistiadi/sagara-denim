<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'KataSandi#2026';

    public function test_guest_cannot_access_user_management_or_options(): void
    {
        $target = $this->makeUser();

        $this->get('/pengguna')->assertRedirect('/login');
        $this->post('/pengguna', $this->userPayload())->assertRedirect('/login');
        $this->patch("/pengguna/{$target->id}", ['name' => 'Baru'])->assertRedirect('/login');
        $this->delete("/pengguna/{$target->id}")->assertRedirect('/login');
        $this->post("/pengguna/{$target->id}/reset-password", $this->resetPayload())
            ->assertRedirect('/login');
        $this->getJson('/options/users')->assertUnauthorized();
    }

    public function test_user_management_requires_admin_but_options_are_available_to_all_roles(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $operator = $this->makeUser(role: UserRole::Operator);
        $qc = $this->makeUser(role: UserRole::Qc);

        foreach ([$operator, $qc] as $user) {
            $this->actingAs($user)
                ->get('/pengguna')
                ->assertForbidden();
            $this->actingAs($user)
                ->getJson('/pengguna')
                ->assertForbidden();
            $this->actingAs($user)
                ->post('/pengguna', $this->userPayload())
                ->assertForbidden();
            $this->actingAs($user)
                ->patch("/pengguna/{$operator->id}", ['name' => 'Diubah'])
                ->assertForbidden();
            $this->actingAs($user)
                ->post("/pengguna/{$operator->id}/reset-password", $this->resetPayload())
                ->assertForbidden();
            $this->actingAs($user)
                ->delete("/pengguna/{$operator->id}")
                ->assertForbidden();

            $options = $this->actingAs($user)->getJson('/options/users');

            $options->assertOk();
            $this->assertContains(
                $operator->id,
                array_column($options->json('items'), 'id'),
            );
        }

        $this->actingAs($admin)
            ->get('/pengguna')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->has('users.items', 3)
                ->missing('users.items.0.password')
                ->missing('users.items.0.remember_token'));
    }

    public function test_user_list_filters_search_and_paginates_in_name_order(): void
    {
        $admin = $this->makeUser(
            name: 'Admin Produksi',
            email: 'admin@sagara.test',
            role: UserRole::Admin,
        );
        $operator = $this->makeUser(
            name: 'Raka Pratama',
            email: 'operator@sagara.test',
            role: UserRole::Operator,
        );
        $qc = $this->makeUser(
            name: 'Sinta Maharani',
            email: 'qc@sagara.test',
            role: UserRole::Qc,
        );

        $this->actingAs($admin)
            ->get('/pengguna?page_size=100')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 3)
                ->where('users.page', 1)
                ->where('users.page_size', 100)
                ->where('users.total_pages', 1)
                ->where('users.items.0.name', 'Admin Produksi')
                ->where('users.items.1.name', 'Raka Pratama')
                ->where('users.items.2.name', 'Sinta Maharani')
                ->where('users.items.0.role', 'admin')
                ->where('users.items.1.is_active', true));

        $this->actingAs($admin)
            ->get('/pengguna?search=sinta')
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 1)
                ->where('users.items.0.role', 'qc'));

        $this->actingAs($admin)
            ->get('/pengguna?search=OPERATOR@SAGARA.TEST')
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 1)
                ->where('users.items.0.name', 'Raka Pratama'));

        $this->actingAs($admin)
            ->get('/pengguna?page_size=2')
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total_pages', 2)
                ->has('users.items', 2));

        $this->actingAs($admin)
            ->get('/pengguna?page_size=2&page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.page', 2)
                ->has('users.items', 1));

        $operator->forceFill(['is_active' => false])->save();

        $this->actingAs($admin)
            ->get('/pengguna?active=nonaktif')
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 1)
                ->where('users.items.0.email', 'operator@sagara.test'));

        $this->actingAs($admin)
            ->get('/pengguna?active=semua&page_size=100')
            ->assertInertia(fn (Assert $page) => $page->where('users.total', 3));
    }

    public function test_create_user_normalizes_fields_and_checks_duplicate_email(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);

        $response = $this->actingAs($admin)->post('/pengguna', $this->userPayload([
            'email' => '  Operator.Baru@Sagara.co.id  ',
            'name' => '  Operator Baru  ',
        ]));

        $response->assertRedirect('/pengguna');
        $response->assertSessionHas('success', 'Pengguna ditambahkan');

        $created = User::query()->where('email', 'operator.baru@sagara.co.id')->firstOrFail();

        $this->assertSame('Operator Baru', $created->name);
        $this->assertSame(UserRole::Operator, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('sandiAman123', $created->password));

        $duplicate = $this->actingAs($admin)->post('/pengguna', $this->userPayload([
            'email' => 'OPERATOR.BARU@sagara.co.id',
        ]));

        $duplicate->assertSessionHasErrors([
            'email' => 'Email pengguna sudah digunakan.',
        ]);
        $this->assertSame(1, User::query()->where('email', 'operator.baru@sagara.co.id')->count());

        $this->actingAs($admin)
            ->postJson('/pengguna', $this->userPayload(['email' => 'operator.baru@sagara.co.id']))
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'email' => 'Email pengguna sudah digunakan.',
            ]);
    }

    public function test_create_user_enforces_password_policy(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);

        foreach (['pendek1', 'hanyahuruf', '12345678'] as $password) {
            $this->actingAs($admin)
                ->post('/pengguna', $this->userPayload(['password' => $password]))
                ->assertSessionHasErrors('password');
        }

        $payload = $this->userPayload();
        unset($payload['password']);

        $this->actingAs($admin)
            ->postJson('/pengguna', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_update_user_and_self_protection(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $operator = $this->makeUser(role: UserRole::Operator);
        $qc = $this->makeUser(role: UserRole::Qc);

        $response = $this->actingAs($admin)->patch("/pengguna/{$operator->id}", [
            'email' => 'raka.baru@sagara.co.id',
            'name' => 'Raka Diubah',
            'role' => 'qc',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Pengguna diperbarui');

        $operator->refresh();
        $this->assertSame('raka.baru@sagara.co.id', $operator->email);
        $this->assertSame('Raka Diubah', $operator->name);
        $this->assertSame(UserRole::Qc, $operator->role);

        $this->actingAs($admin)
            ->patch("/pengguna/{$operator->id}", ['email' => $qc->email])
            ->assertSessionHasErrors([
                'email' => 'Email pengguna sudah digunakan.',
            ]);

        $this->actingAs($admin)
            ->patch("/pengguna/{$operator->id}", [])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->patch("/pengguna/{$admin->id}", ['is_active' => false])
            ->assertSessionHasErrors([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);

        $this->actingAs($admin)
            ->patch("/pengguna/{$admin->id}", ['role' => 'operator'])
            ->assertSessionHasErrors([
                'role' => 'Anda tidak dapat mengubah peran akun sendiri.',
            ]);

        $this->assertSame(UserRole::Qc, $operator->refresh()->role);
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_deactivation_revokes_sessions_and_blocks_login(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $operator = $this->makeUser(
            role: UserRole::Operator,
            email: 'operator@sagara.test',
        );

        $sessionId = $this->seedSession($operator);

        $this->actingAs($admin)
            ->delete("/pengguna/{$operator->id}")
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengguna dinonaktifkan');

        $this->assertFalse($operator->refresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
        $this->assertNull(app(AuthService::class)->verifyCredentials(
            'operator@sagara.test',
            self::PASSWORD,
        ));

        $this->actingAs($admin)
            ->delete("/pengguna/{$admin->id}")
            ->assertSessionHasErrors([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
    }

    public function test_change_role_revokes_sessions(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $operator = $this->makeUser(role: UserRole::Operator);
        $sessionId = $this->seedSession($operator);

        $this->actingAs($admin)
            ->patch("/pengguna/{$operator->id}", ['role' => 'qc'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengguna diperbarui');

        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    }

    public function test_reset_password_revokes_sessions_and_uses_new_password(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $operator = $this->makeUser(
            role: UserRole::Operator,
            email: 'operator@sagara.test',
        );
        $sessionId = $this->seedSession($operator);

        $this->actingAs($admin)
            ->post("/pengguna/{$operator->id}/reset-password", $this->resetPayload('pendek1'))
            ->assertSessionHasErrors('new_password');

        $response = $this->actingAs($admin)
            ->post("/pengguna/{$operator->id}/reset-password", $this->resetPayload());

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Kata sandi berhasil direset.');
        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
        $this->assertTrue(Hash::check('sandiBaru456', $operator->refresh()->password));
        $this->assertFalse(Hash::check(self::PASSWORD, $operator->password));
    }

    public function test_reset_own_password_allowed_and_forces_login_again(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $sessionId = $this->seedSession($admin);

        $response = $this->actingAs($admin)
            ->post("/pengguna/{$admin->id}/reset-password", $this->resetPayload());

        $response->assertRedirect('/login');
        $response->assertSessionHas('success', 'Kata sandi berhasil direset.');
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
        $this->assertTrue(Hash::check('sandiBaru456', $admin->refresh()->password));
    }

    public function test_user_not_found_returns_not_found(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $missingId = '00000000-0000-0000-0000-000000000000';

        $this->actingAs($admin)
            ->patch("/pengguna/{$missingId}", ['name' => 'Tidak Ada'])
            ->assertNotFound();
        $this->actingAs($admin)
            ->post("/pengguna/{$missingId}/reset-password", $this->resetPayload())
            ->assertNotFound();
        $this->actingAs($admin)
            ->delete("/pengguna/{$missingId}")
            ->assertNotFound();
    }

    public function test_user_options_only_include_active_users_without_email(): void
    {
        $admin = $this->makeUser(
            name: 'Admin Produksi',
            email: 'admin@sagara.test',
            role: UserRole::Admin,
        );
        $operator = $this->makeUser(
            name: 'Raka Pratama',
            email: 'operator@sagara.test',
            role: UserRole::Operator,
        );
        $qc = $this->makeUser(
            name: 'Sinta Maharani',
            email: 'qc@sagara.test',
            role: UserRole::Qc,
        );
        $inactive = $this->makeUser(
            name: 'Nonaktif',
            email: 'nonaktif@sagara.test',
            role: UserRole::Operator,
            active: false,
        );

        $response = $this->actingAs($qc)->getJson('/options/users');

        $response->assertOk();
        $this->assertSame(3, $response->json('total'));
        $this->assertSame(
            ['Admin Produksi', 'Raka Pratama', 'Sinta Maharani'],
            array_column($response->json('items'), 'name'),
        );

        foreach ($response->json('items') as $item) {
            $this->assertArrayNotHasKey('email', $item);
        }

        $this->assertNotContains($inactive->id, array_column($response->json('items'), 'id'));
        $this->assertSame(
            ['admin', 'operator', 'qc'],
            array_column($response->json('items'), 'role'),
        );

        $filtered = $this->actingAs($operator)->getJson('/options/users?search=sinta');
        $filtered->assertOk();
        $this->assertSame(1, $filtered->json('total'));
        $this->assertSame('qc', $filtered->json('items.0.role'));
        $this->assertArrayNotHasKey('email', $filtered->json('items.0'));

        $byEmail = $this->actingAs($operator)
            ->getJson('/options/users?search=OPERATOR@SAGARA.TEST');

        $byEmail->assertOk();
        $this->assertSame(1, $byEmail->json('total'));
        $this->assertSame('Raka Pratama', $byEmail->json('items.0.name'));
        $this->assertArrayNotHasKey('email', $byEmail->json('items.0'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function userPayload(array $overrides = []): array
    {
        return [
            'email' => 'operator.baru@sagara.co.id',
            'name' => 'Operator Baru',
            'role' => 'operator',
            'password' => 'sandiAman123',
            ...$overrides,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function resetPayload(string $password = 'sandiBaru456'): array
    {
        return ['new_password' => $password];
    }

    private function makeUser(
        string $name = 'Pengguna Uji',
        ?string $email = null,
        UserRole $role = UserRole::Operator,
        bool $active = true,
    ): User {
        return User::factory()->create([
            'name' => $name,
            'email' => $email ?? 'pengguna+'.Str::lower(Str::random(10)).'@sagara.test',
            'role' => $role,
            'is_active' => $active,
            'password' => self::PASSWORD,
        ]);
    }

    private function seedSession(User $user): string
    {
        $sessionId = Str::random(40);

        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        return $sessionId;
    }
}
