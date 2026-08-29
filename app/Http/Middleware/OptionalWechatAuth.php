<?php

namespace App\Http\Middleware;

use App\Services\WechatAuthService;
use Closure;
use Illuminate\Http\Request;

class OptionalWechatAuth
{
    public function __construct(private WechatAuthService $auth) {}

    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization', '');
        $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : $request->header('X-Auth-Token');
        $customer = $this->auth->customerFromToken($token);
        if ($customer) {
            $request->attributes->set('wechat_customer', $customer);
        }

        return $next($request);
    }
}
