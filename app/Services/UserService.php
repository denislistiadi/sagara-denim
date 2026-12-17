<?php

namespace App\Services;

use App\Enums\ActiveFilter;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logika bisnis pengguna dan siklus sesinya.
 */
class UserService
{
    public function __construct(private readonly SessionRevoker $sessions) {}

    public function listUsers(
        ActiveFilter $active,
        ?string $search,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        $query = User::query();

        if ($active === ActiveFilter::Aktif) {
            $query->where('is_active', true);
        } elseif ($active === ActiveFilter::Nonaktif) {
            $query->where('is_active', false);
        }

        $term = $search !== null ? trim($search) : '';
        if ($term !== '') {
            $pattern = '%'.Str::lower($term).'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
            });
        }

        $query->orderBy('name')->orderBy('email')->orderBy('id');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function createUser(array $data): User
    {
        $email = (string) $data['email'];
        $this->ensureUniqueEmail($email);

        $data['role'] ??= UserRole::Operator->value;
        $data['is_active'] ??= true;
        $data['is_active'] = (bool) $data['is_active'];

        return User::create($data);
    }

    public function updateUser(User $user, array $data, User $actor): User
    {
        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        $isSelf = $user->is($actor);
        $roleChanged = array_key_exists('role', $data)
            && (string) $data['role'] !== $user->role->value;
        $deactivated = array_key_exists('is_active', $data)
            && $data['is_active'] === false
            && $user->is_active;

        if ($isSelf && array_key_exists('is_active', $data) && $data['is_active'] === false) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        if ($isSelf && $roleChanged) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat mengubah peran akun sendiri.',
            ]);
        }

        if (array_key_exists('email', $data)) {
            $this->ensureUniqueEmail((string) $data['email'], $user->id);
        }

        $user->fill($data)->save();

        if ($deactivated) {
            $this->sessions->revokeForUser($user->id);
        } elseif ($roleChanged) {
            $this->sessions->revokeForUser($user->id);
        }

        return $user->refresh();
    }

    public function deactivateUser(User $user, User $actor): User
    {
        return $this->updateUser($user, ['is_active' => false], $actor);
    }

    public function resetPassword(User $user, string $password): User
    {
        $user->password = $password;
        $user->save();

        $this->sessions->revokeForUser($user->id);

        return $user->refresh();
    }

    /**
     * @return array<int, array{id: string, name: string, role: string}>
     */
    public function userOptions(?string $search): array
    {
        $term = $search !== null ? trim($search) : '';

        return User::query()
            ->where('is_active', true)
            ->when($term !== '', function (Builder $query) use ($term): void {
                $pattern = '%'.Str::lower($term).'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
                });
            })
            ->orderBy('name')
            ->orderBy('email')
            ->orderBy('id')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
            ])
            ->all();
    }

    private function ensureUniqueEmail(string $email, ?string $ignoreId = null): void
    {
        $query = User::query()->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))]);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email pengguna sudah digunakan.',
            ]);
        }
    }
}
