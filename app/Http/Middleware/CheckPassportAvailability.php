<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Passport\Contracts\DeviceUserCodeViewResponse;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

class CheckPassportAvailability
{
    public function handle(Request $request, Closure $next): Response
    {
        // 로그인 필수 경로의 인증 판단은 기존 Passport 미들웨어에 맡긴다.
        if (! $request->routeIs('passport.token', 'passport.authorizations.authorize', 'passport.device', 'passport.device.code')) {
            return $next($request);
        }

        $missingDeviceView = $request->routeIs('passport.device') && ! app()->bound(DeviceUserCodeViewResponse::class);
        if (! $missingDeviceView && $this->hasKey('private') && $this->hasKey('public')) {
            return $next($request);
        }

        $message = '현재 외부 인증 서비스를 이용할 수 없습니다. 관리자에게 문의해 주세요.';
        $headers = ['Cache-Control' => 'no-store'];
        if ($request->expectsJson() || $request->isMethod('post')) {
            return response()->json([
                'error' => 'temporarily_unavailable',
                'error_description' => $message,
            ], 503, $headers);
        }

        return response($message, 503, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function hasKey(string $type): bool
    {
        return filled(config("passport.{$type}_key")) || is_readable(Passport::keyPath("oauth-{$type}.key"));
    }
}
