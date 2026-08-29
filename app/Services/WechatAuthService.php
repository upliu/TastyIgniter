<?php

namespace App\Services;

use App\Models\WechatCustomer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WechatAuthService
{
    public function __construct(private LoyaltyService $loyalty) {}

    public function login(string $code, ?string $nickname = null): array
    {
        $openid = $this->resolveOpenid($code);
        $isNew = false;

        $customer = WechatCustomer::query()->where('openid', $openid)->first();
        if (! $customer) {
            $isNew = true;
            $customer = WechatCustomer::query()->create([
                'openid' => $openid,
                'nickname' => $nickname ?: '食客'.substr($openid, -4),
                'token' => Str::random(64),
                'token_expires_at' => now()->addDays(30),
            ]);
            $this->loyalty->grant($customer, (int) config('wechat_dinein.loyalty.register_bonus', 50), 'register');
        } else {
            $customer->token = Str::random(64);
            $customer->token_expires_at = now()->addDays(30);
            if ($nickname) {
                $customer->nickname = $nickname;
            }
            $customer->save();
        }

        $wallet = $this->loyalty->wallet($customer);

        return [
            'token' => $customer->token,
            'openid' => $customer->openid,
            'nickname' => $customer->nickname,
            'is_new' => $isNew,
            'points' => $wallet->available(),
        ];
    }

    public function customerFromToken(?string $token): ?WechatCustomer
    {
        if (! $token) {
            return null;
        }

        return WechatCustomer::query()
            ->where('token', $token)
            ->where(function ($q) {
                $q->whereNull('token_expires_at')->orWhere('token_expires_at', '>', now());
            })
            ->first();
    }

    private function resolveOpenid(string $code): string
    {
        $appid = (string) config('wechat_dinein.mini_appid');
        $secret = (string) config('wechat_dinein.mini_secret');

        if ($appid === '' || $secret === '' || str_starts_with($code, 'mock')) {
            return 'wx_'.substr(sha1($code ?: 'guest'), 0, 16);
        }

        $response = Http::get('https://api.weixin.qq.com/sns/jscode2session', [
            'appid' => $appid,
            'secret' => $secret,
            'js_code' => $code,
            'grant_type' => 'authorization_code',
        ])->json();

        if (empty($response['openid'])) {
            throw new InvalidArgumentException($response['errmsg'] ?? '微信登录失败');
        }

        return $response['openid'];
    }
}
