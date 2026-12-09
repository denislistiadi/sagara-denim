<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use App\Services\LoginBlock;
use App\Services\LoginRateLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    private const INVALID_CREDENTIALS = 'Email atau kata sandi salah.';

    private const LOGIN_BLOCKED = 'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.';

    /**
     * Tampilkan halaman login.
     */
    public function showLogin(): InertiaResponse
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Verifikasi kredensial dan mulai sesi database.
     */
    public function login(
        LoginRequest $request,
        AuthService $auth,
        LoginRateLimiter $limiter,
    ): Response {
        $email = (string) $request->validated('email');
        $ip = $request->ip();

        $block = $limiter->check($email, $ip);

        if ($block !== null) {
            return $this->blockedResponse($request, $block);
        }

        $user = $auth->verifyCredentials(
            $email,
            (string) $request->validated('password'),
        );

        if ($user === null) {
            $limiter->recordFailure($email, $ip);

            return redirect()
                ->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => self::INVALID_CREDENTIALS]);
        }

        $limiter->clear($email, $ip);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($this->safeNext($request) ?? '/');
    }

    /**
     * Akhiri sesi pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Logout berhasil.');
    }

    /**
     * Respons 429 yang tetap valid untuk Inertia.
     */
    private function blockedResponse(Request $request, LoginBlock $block): Response
    {
        return Inertia::render('Auth/Login', [
            'errors' => ['email' => self::LOGIN_BLOCKED],
        ])->toResponse($request)
            ->setStatusCode(Response::HTTP_TOO_MANY_REQUESTS)
            ->header('Retry-After', (string) $block->retryAfterSeconds);
    }

    /**
     * Ambil tujuan login yang aman dari query string.
     */
    private function safeNext(Request $request): ?string
    {
        $next = $request->query('next');

        if (
            ! is_string($next)
            || ! str_starts_with($next, '/')
            || str_starts_with($next, '//')
            || str_contains($next, '\\')
        ) {
            return null;
        }

        return $next;
    }
}
