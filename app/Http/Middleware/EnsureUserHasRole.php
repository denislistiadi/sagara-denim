<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi rute ke peran tertentu, misalnya role:admin atau role:admin,operator.
 */
class EnsureUserHasRole
{
    private const MESSAGE = 'Anda tidak memiliki akses ke sumber daya ini.';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role->value, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => self::MESSAGE],
                    Response::HTTP_FORBIDDEN,
                );
            }

            abort(Response::HTTP_FORBIDDEN, self::MESSAGE);
        }

        return $next($request);
    }
}
