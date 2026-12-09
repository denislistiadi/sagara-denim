<?php

namespace App\Http\Middleware;

use App\Services\SessionRevoker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Putuskan sesi pengguna yang dinonaktifkan di tengah jalan.
 */
class EnsureUserIsActive
{
    public function __construct(private readonly SessionRevoker $sessions) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            $this->sessions->revokeForUser($user->id);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => 'Sesi tidak valid atau sudah berakhir.'],
                    Response::HTTP_UNAUTHORIZED,
                );
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
