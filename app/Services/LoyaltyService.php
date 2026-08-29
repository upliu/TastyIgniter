<?php

namespace App\Services;

use App\Models\LoyaltyLedger;
use App\Models\LoyaltyWallet;
use App\Models\Order;
use App\Models\WechatCustomer;
use InvalidArgumentException;

class LoyaltyService
{
    public function rules(): array
    {
        return config('wechat_dinein.loyalty');
    }

    public function wallet(WechatCustomer $customer): LoyaltyWallet
    {
        return LoyaltyWallet::query()->firstOrCreate(
            ['wechat_customer_id' => $customer->id],
            ['balance' => 0, 'frozen' => 0]
        );
    }

    public function grant(WechatCustomer $customer, int $points, string $reason, ?int $orderId = null): void
    {
        if ($points <= 0) {
            return;
        }

        $wallet = $this->wallet($customer);
        $wallet->balance += $points;
        $wallet->save();

        LoyaltyLedger::query()->create([
            'wechat_customer_id' => $customer->id,
            'order_id' => $orderId,
            'delta' => $points,
            'reason' => $reason,
            'balance_after' => $wallet->balance,
        ]);
    }

    public function freeze(WechatCustomer $customer, int $points): void
    {
        if ($points <= 0) {
            return;
        }

        $wallet = $this->wallet($customer);
        if ($wallet->available() < $points) {
            throw new InvalidArgumentException('积分不足');
        }

        $wallet->frozen += $points;
        $wallet->save();
    }

    public function confirmRedeem(WechatCustomer $customer, Order $order): void
    {
        $points = (int) $order->points_used;
        if ($points <= 0) {
            return;
        }

        $wallet = $this->wallet($customer);
        $wallet->frozen = max(0, $wallet->frozen - $points);
        $wallet->balance = max(0, $wallet->balance - $points);
        $wallet->save();

        LoyaltyLedger::query()->create([
            'wechat_customer_id' => $customer->id,
            'order_id' => $order->id,
            'delta' => -$points,
            'reason' => 'order_redeem',
            'balance_after' => $wallet->balance,
        ]);
    }

    public function releaseFrozen(WechatCustomer $customer, int $points): void
    {
        if ($points <= 0) {
            return;
        }

        $wallet = $this->wallet($customer);
        $wallet->frozen = max(0, $wallet->frozen - $points);
        $wallet->save();
    }

    public function earnFromOrder(Order $order): int
    {
        $rules = $this->rules();
        $base = max(0, (float) $order->payable - (float) $order->delivery_fee);
        $points = (int) floor($base * ($rules['earn_per_yuan'] ?? 1));
        if ($points <= 0) {
            return 0;
        }

        $customer = WechatCustomer::query()->find($order->wechat_customer_id);
        if ($customer) {
            $this->grant($customer, $points, 'order_earn', $order->id);
        }

        return $points;
    }

    public function redeemPreview(int $available, float $itemsTotal, int $requested): array
    {
        $rules = $this->rules();
        $perYuan = (int) ($rules['redeem_points_per_yuan'] ?? 100);
        $min = (int) ($rules['min_redeem_points'] ?? 100);
        $maxPercent = (int) ($rules['max_redeem_percent'] ?? 50);

        if ($requested <= 0) {
            return ['points' => 0, 'discount' => 0.0];
        }

        if ($requested < $min) {
            throw new InvalidArgumentException('最少使用'.$min.'积分');
        }

        $capYuan = $itemsTotal * ($maxPercent / 100);
        $capPoints = (int) floor($capYuan * $perYuan);
        $use = min($requested, $available, $capPoints);
        $use = (int) (floor($use / $perYuan) * $perYuan);

        if ($use < $min) {
            return ['points' => 0, 'discount' => 0.0];
        }

        return [
            'points' => $use,
            'discount' => round($use / $perYuan, 2),
        ];
    }
}
