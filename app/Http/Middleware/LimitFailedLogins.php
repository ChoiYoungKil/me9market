<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class LimitFailedLogins
{
    public function handle(Request $request, Closure $next): Response
    {
        $identity = $request->routeIs('admin.login.submit', 'distributor.login.submit')
            ? $request->input('email') : $request->input('login_id', $request->input('email'));
        if (!is_string($identity) || !is_string($request->input('password'))) {
            return $next($request);
        }

        $key = 'failed-login:'.hash('sha256', implode('|', [
            $request->route()->getName(), $request->ip(), mb_strtolower(trim($identity)),
        ]));
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);
            abort(429, "로그인에 여러 번 실패했습니다. {$seconds}초 후 다시 시도해 주세요.", ['Retry-After' => $seconds]);
        }

        // All six login controllers rotate the session on successful authentication.
        $sessionId = $request->session()->getId();
        $response = $next($request);
        if ($request->session()->getId() !== $sessionId && $response->isRedirection()) {
            RateLimiter::clear($key);
        } elseif ($response->isRedirection() || $response->getStatusCode() === 422) {
            RateLimiter::hit($key, 60);
        }

        return $response;
    }
}
