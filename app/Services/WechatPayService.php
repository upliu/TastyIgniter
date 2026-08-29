<?php

namespace App\Services;

use App\Models\Order;
use App\Models\WechatCustomer;
use Illuminate\Support\Str;

class WechatPayService
{
    public function isMock(): bool
    {
        return (bool) config('wechat_dinein.pay_mock', true)
            || ! config('wechat_dinein.pay_mch_id');
    }

    public function createPrepay(Order $order, WechatCustomer $customer): array
    {
        if ($this->isMock()) {
            return [
                'mock' => true,
                'timeStamp' => (string) time(),
                'nonceStr' => Str::random(16),
                'package' => 'prepay_id=mock_'.$order->order_number,
                'signType' => 'MD5',
                'paySign' => 'MOCK_SIGN',
            ];
        }

        // Real JSAPI unified order would go here using mch credentials.
        return [
            'mock' => false,
            'timeStamp' => (string) time(),
            'nonceStr' => Str::random(16),
            'package' => 'prepay_id=pending',
            'signType' => 'MD5',
            'paySign' => '',
            'message' => '请配置微信支付商户号后启用正式支付',
        ];
    }
}
