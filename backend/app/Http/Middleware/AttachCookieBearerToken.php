<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AttachCookieBearerToken
{
    public const COOKIE_NAME = 'vm_auth_token';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->bearerToken() && $request->hasCookie(self::COOKIE_NAME)) {
            $token = (string) $request->cookie(self::COOKIE_NAME);
            if ($token !== '') {
                $request->headers->set('Authorization', 'Bearer '.$token);
            }
        }

        return $next($request);
    }
}
