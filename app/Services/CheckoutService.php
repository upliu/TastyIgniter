<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\WechatCustomer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CheckoutService
{
    public function __construct(
        private QuoteService $quotes,
        private LoyaltyService $loyalty,
        private WechatPayService $pay,
    ) {}

    public function checkout(array $payload, WechatCustomer $customer): array
    {
        $quote = $this->quotes->quote($payload, $customer);

        return DB::transaction(function () use ($payload, $customer, $quote) {
            if ($quote['points_used'] > 0) {
                $this->loyalty->freeze($customer, $quote['points_used']);
            }

            $order = Order::query()->create([
                'order_number' => 'SI'.now()->format('ymdHis').Str::upper(Str::random(4)),
                'wechat_customer_id' => $customer->id,
                'location_id' => $quote['location']['id'],
                'order_type' => $quote['order_type'],
                'table_id' => $quote['fulfillment']['table_id'] ?? null,
                'dinein_session_id' => $quote['fulfillment']['session_id'] ?? null,
                'guest_count' => $quote['fulfillment']['guest_count'] ?? null,
                'address_id' => $quote['fulfillment']['address_id'] ?? null,
                'address_snapshot' => $quote['fulfillment']['address'] ?? null,
                'telephone' => $quote['fulfillment']['telephone'] ?? $payload['telephone'] ?? null,
                'pickup_at' => $quote['fulfillment']['pickup_at'] ?? null,
                'comment' => $payload['comment'] ?? null,
                'items_total' => $quote['items_total'],
                'delivery_fee' => $quote['delivery_fee'],
                'points_used' => $quote['points_used'],
                'points_discount' => $quote['points_discount'],
                'payable' => $quote['payable'],
                'status' => 'pending_payment',
                'payment' => 'wechat',
                'processed' => false,
            ]);

            foreach ($quote['items'] as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'menu_id' => $item['menu_id'],
                    'name' => $item['name'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'options' => $item['options'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            $payment = $this->pay->createPrepay($order, $customer);

            if ($this->pay->isMock()) {
                $this->markPaid($order, $customer, 'mock_'.$order->order_number);
            }

            $order->load(['items', 'location', 'diningTable']);

            return [
                'order' => $order->toApiArray(),
                'payment' => $payment,
            ];
        });
    }

    public function markPaid(Order $order, ?WechatCustomer $customer = null, ?string $ref = null): Order
    {
        if ($order->processed) {
            return $order;
        }

        $customer = $customer ?: $order->customer ?? \App\Models\WechatCustomer::query()->find($order->wechat_customer_id);
        if (! $customer) {
            throw new InvalidArgumentException('订单用户不存在');
        }

        $this->loyalty->confirmRedeem($customer, $order);
        $earned = $this->loyalty->earnFromOrder($order);

        $order->processed = true;
        $order->status = 'paid';
        $order->payment_ref = $ref;
        $order->points_earned = $earned;
        $order->save();

        return $order->fresh(['items', 'location', 'diningTable']);
    }

    public function handleNotify(array $payload): Order
    {
        $orderNumber = $payload['out_trade_no'] ?? $payload['order_number'] ?? null;
        $order = Order::query()->where('order_number', $orderNumber)->first();
        if (! $order) {
            throw new InvalidArgumentException('订单不存在');
        }

        return $this->markPaid($order, null, $payload['transaction_id'] ?? $payload['payment_ref'] ?? null);
    }
}
