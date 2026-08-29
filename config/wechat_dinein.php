<?php

return [
    'mini_appid' => env('WECHAT_MINI_APPID', ''),
    'mini_secret' => env('WECHAT_MINI_SECRET', ''),
    'pay_mch_id' => env('WECHAT_PAY_MCH_ID', ''),
    'pay_key' => env('WECHAT_PAY_KEY', ''),
    'pay_notify_url' => env('WECHAT_PAY_NOTIFY_URL', ''),
    'pay_mock' => env('WECHAT_PAY_MOCK', true),

    'loyalty' => [
        'register_bonus' => 50,
        'earn_per_yuan' => 1,
        'redeem_points_per_yuan' => 100,
        'min_redeem_points' => 100,
        'max_redeem_percent' => 50,
    ],
];
