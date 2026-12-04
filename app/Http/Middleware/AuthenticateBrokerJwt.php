<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthenticateBrokerJwt
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        abort_unless($token, Response::HTTP_UNAUTHORIZED);

        try {
            // Checks the signature and expiry; no user is loaded from the database.
            $payload = JWTAuth::setToken($token)->getPayload();
        } catch (JWTException) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set('broker_email', $payload->get('sub'));

        return $next($request);
    }
}
