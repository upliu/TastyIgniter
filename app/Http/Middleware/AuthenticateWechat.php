<?php

namespace App\Http\Middleware;

use App\Services\WechatAuthService;
use Closure;
use Illuminate\Http\Request;

class AuthenticateWechat
{
    public function __construct(private WechatAuthService $auth) {}

    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization', '');
        $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : $request->header('X-Auth-Token');
        $customer = $this->auth->customerFromToken($token);

        if (! $customer) {
            return response()->json(['message' => '请先登录'], 401);
        }

        $request->attributes->set('wechat_customer', $customer);

        return $next($request);
    }
}
