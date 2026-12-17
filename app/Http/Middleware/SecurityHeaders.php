<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * CSP ketat untuk respons API/JSON, setara backend/app/core/security/headers.py.
     */
    private const API_CSP = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'";

    /**
     * CSP untuk dokumen HTML aplikasi. Aset dilayani dari origin sendiri.
     */
    private const APP_CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->setIfMissing($response, 'X-Content-Type-Options', 'nosniff');
        $this->setIfMissing($response, 'X-Frame-Options', 'DENY');
        $this->setIfMissing($response, 'Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->setIfMissing(
            $response,
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=()',
        );

        if (app()->isProduction()) {
            $this->setIfMissing(
                $response,
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );

            $isApiRequest = $request->is('api/*', 'options/*') || $request->expectsJson();

            $this->setIfMissing(
                $response,
                'Content-Security-Policy',
                $isApiRequest ? self::API_CSP : self::APP_CSP,
            );
        }

        return $response;
    }

    /**
     * Hormati header yang sudah ditetapkan handler atau reverse proxy.
     */
    private function setIfMissing(Response $response, string $name, string $value): void
    {
        if (! $response->headers->has($name)) {
            $response->headers->set($name, $value);
        }
    }
}
