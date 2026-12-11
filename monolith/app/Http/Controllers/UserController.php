<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesListFilters;
use App\Http\Requests\Users\ResetPasswordRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class UserController extends Controller
{
    use ValidatesListFilters;

    public function index(Request $request, UserService $service): InertiaResponse
    {
        $filters = $this->listFilters($request);
        $users = $service->listUsers(
            $filters['active'],
            $filters['search'],
            $filters['page'],
            $filters['page_size'],
        );

        $users->through(fn (User $user): array => [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ]);

        return Inertia::render('Users/Index', [
            'users' => [
                'items' => $users->items(),
                'total' => $users->total(),
                'page' => $users->currentPage(),
                'page_size' => $users->perPage(),
                'total_pages' => $users->lastPage(),
            ],
            'filters' => [
                'search' => $filters['search'] ?? '',
                'active' => $filters['active']->value,
                'page' => $users->currentPage(),
                'page_size' => $users->perPage(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request, UserService $service): RedirectResponse
    {
        $user = $service->createUser($request->validated());

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna ditambahkan')
            ->with('toast', [
                'title' => 'Pengguna ditambahkan',
                'description' => "{$user->name} dapat masuk menggunakan kata sandi yang ditetapkan.",
                'variant' => 'success',
            ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        UserService $service,
    ): RedirectResponse {
        $actor = $request->user();
        abort_if($actor === null, 401);

        $data = $request->validated();
        $saved = $service->updateUser($user, $data, $actor);
        $activating = array_keys($data) === ['is_active'] && (bool) $data['is_active'];

        if ($activating) {
            return redirect()
                ->back()
                ->with('success', 'Pengguna diaktifkan')
                ->with('toast', [
                    'title' => 'Pengguna diaktifkan',
                    'description' => "{$saved->name} dapat masuk kembali ke aplikasi.",
                    'variant' => 'success',
                ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Pengguna diperbarui')
            ->with('toast', [
                'title' => 'Pengguna diperbarui',
                'description' => "Data akun {$saved->name} berhasil disimpan.",
                'variant' => 'success',
            ]);
    }

    public function destroy(Request $request, User $user, UserService $service): RedirectResponse
    {
        $actor = $request->user();
        abort_if($actor === null, 401);

        $saved = $service->deactivateUser($user, $actor);

        return redirect()
            ->back()
            ->with('success', 'Pengguna dinonaktifkan')
            ->with('toast', [
                'title' => 'Pengguna dinonaktifkan',
                'description' => "{$saved->name} tidak dapat masuk dan seluruh sesinya telah dicabut.",
                'variant' => 'success',
            ]);
    }

    public function resetPassword(
        ResetPasswordRequest $request,
        User $user,
        UserService $service,
    ): RedirectResponse {
        $actor = $request->user();
        abort_if($actor === null, 401);

        $service->resetPassword($user, (string) $request->validated('new_password'));

        if ($actor->is($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('success', 'Kata sandi berhasil direset.')
                ->with('toast', [
                    'title' => 'Kata sandi direset',
                    'description' => 'Anda akan keluar dan harus masuk kembali dengan kata sandi baru.',
                    'variant' => 'success',
                ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Kata sandi berhasil direset.')
            ->with('toast', [
                'title' => 'Kata sandi direset',
                'description' => "{$user->name} harus masuk kembali dengan kata sandi baru.",
                'variant' => 'success',
            ]);
    }
}
