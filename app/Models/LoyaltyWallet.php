<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyWallet extends Model
{
    protected $table = 'wechat_loyalty_wallets';

    protected $fillable = ['wechat_customer_id', 'balance', 'frozen'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(WechatCustomer::class, 'wechat_customer_id');
    }

    public function available(): int
    {
        return max(0, $this->balance - $this->frozen);
    }
}
