<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WechatCustomer extends Model
{
    protected $table = 'wechat_customers';

    protected $fillable = ['openid', 'nickname', 'token', 'token_expires_at'];

    protected $casts = [
        'token_expires_at' => 'datetime',
    ];

    public function wallet(): HasOne
    {
        return $this->hasOne(LoyaltyWallet::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
