<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyLedger extends Model
{
    protected $table = 'wechat_loyalty_ledgers';

    protected $fillable = [
        'wechat_customer_id', 'order_id', 'delta', 'reason', 'balance_after',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(WechatCustomer::class, 'wechat_customer_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'delta' => $this->delta,
            'reason' => $this->reason,
            'balance_after' => $this->balance_after,
            'order_id' => $this->order_id,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
