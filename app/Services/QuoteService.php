<?php

namespace App\Services;

use App\Models\CustomerAddress;
use App\Models\DineinSession;
use App\Models\Location;
use App\Models\MenuItem;
use App\Models\WechatCustomer;
use Carbon\Carbon;
use InvalidArgumentException;

class QuoteService
{
    public function __construct(private LoyaltyService $loyalty) {}

    public function quote(array $payload, ?WechatCustomer $customer = null): array
    {
        $orderType = $payload['order_type'] ?? null;
        if (! in_array($orderType, ['dinein', 'delivery', 'collection'], true)) {
            throw new InvalidArgumentException('无效的就餐方式');
        }

        $location = Location::query()->find($payload['location_id'] ?? null);
        if (! $location || ! $location->is_open) {
            throw new InvalidArgumentException('门店不存在或未营业');
        }

        $items = $this->priceItems($payload['items'] ?? []);
        $itemsTotal = array_sum(array_column($items, 'subtotal'));
        $deliveryFee = 0.0;
        $fulfillment = [];

        if ($orderType === 'dinein') {
            $session = DineinSession::query()
                ->with('diningTable')
                ->where('id', $payload['session_id'] ?? 0)
                ->where('location_id', $location->id)
                ->where('status', 'open')
                ->first();
            if (! $session) {
                throw new InvalidArgumentException('请先确认桌号和人数');
            }
            if (! $location->dinein_enabled) {
                throw new InvalidArgumentException('本店暂不支持堂食');
            }
            $fulfillment = [
                'session_id' => $session->id,
                'table_id' => $session->table_id,
                'table_name' => $session->diningTable?->name,
                'guest_count' => $session->guest_count,
            ];
        }

        if ($orderType === 'delivery') {
            if (! $location->delivery_enabled) {
                throw new InvalidArgumentException('本店暂不支持外卖');
            }
            if ($itemsTotal < (float) $location->min_delivery_amount) {
                throw new InvalidArgumentException('未满起送价 ¥'.number_format((float) $location->min_delivery_amount, 2));
            }
            $address = null;
            if (! empty($payload['address_id']) && $customer) {
                $address = CustomerAddress::query()
                    ->where('wechat_customer_id', $customer->id)
                    ->where('id', $payload['address_id'])
                    ->first();
            }
            if (! $address && empty($payload['address'])) {
                throw new InvalidArgumentException('请填写收货地址');
            }
            $telephone = $address?->telephone ?: ($payload['telephone'] ?? null);
            if (! $telephone) {
                throw new InvalidArgumentException('请填写联系电话');
            }
            $deliveryFee = (float) $location->delivery_fee;
            $fulfillment = [
                'address_id' => $address?->id,
                'address' => $address?->address ?: ($payload['address'] ?? ''),
                'contact_name' => $address?->contact_name ?: ($payload['contact_name'] ?? ''),
                'telephone' => $telephone,
            ];
        }

        if ($orderType === 'collection') {
            if (! $location->collection_enabled) {
                throw new InvalidArgumentException('本店暂不支持自取');
            }
            $telephone = $payload['telephone'] ?? null;
            if (! $telephone) {
                throw new InvalidArgumentException('请填写联系电话');
            }
            $pickupAt = $payload['pickup_at'] ?? null;
            if (! $pickupAt) {
                throw new InvalidArgumentException('请选择取餐时间');
            }
            $pickup = Carbon::parse($pickupAt);
            if ($pickup->lt(now()->addMinutes((int) $location->collection_lead_minutes - 1))) {
                throw new InvalidArgumentException('取餐时间过早，请选择约'.$location->collection_lead_minutes.'分钟后');
            }
            $fulfillment = [
                'telephone' => $telephone,
                'pickup_at' => $pickup->format('Y-m-d H:i'),
            ];
        }

        $requestedPoints = (int) ($payload['points'] ?? 0);
        $available = $customer ? $this->loyalty->wallet($customer)->available() : 0;
        $redeem = $this->loyalty->redeemPreview($available, $itemsTotal, $requestedPoints);

        $payable = round($itemsTotal + $deliveryFee - $redeem['discount'], 2);

        return [
            'order_type' => $orderType,
            'location' => $location->toApiArray(),
            'items' => $items,
            'items_total' => round($itemsTotal, 2),
            'delivery_fee' => round($deliveryFee, 2),
            'points_available' => $available,
            'points_used' => $redeem['points'],
            'points_discount' => $redeem['discount'],
            'payable' => max(0, $payable),
            'fulfillment' => $fulfillment,
            'loyalty_rules' => $this->loyalty->rules(),
        ];
    }

    public function priceItems(array $rawItems): array
    {
        if ($rawItems === []) {
            throw new InvalidArgumentException('请先选择菜品');
        }

        $priced = [];
        foreach ($rawItems as $row) {
            $menu = MenuItem::query()->with('options')->where('status', true)->find($row['menu_id'] ?? null);
            if (! $menu) {
                throw new InvalidArgumentException('菜品不存在或已下架');
            }
            if ($menu->stock_qty !== null && $menu->stock_qty <= 0) {
                throw new InvalidArgumentException($menu->name.'已售罄');
            }

            $qty = max(1, (int) ($row['qty'] ?? 1));
            $unit = (float) $menu->price;
            $selected = [];
            $incoming = $row['options'] ?? [];

            foreach ($menu->options as $option) {
                $chosen = collect($incoming)->firstWhere('option_id', $option->id);
                $valueIds = $chosen['value_ids'] ?? [];
                if ($option->is_required && $valueIds === []) {
                    throw new InvalidArgumentException('请选择'.$menu->name.'的'.$option->name);
                }
                foreach ($option->values as $value) {
                    if (in_array($value['id'], $valueIds, true) || in_array((string) $value['id'], $valueIds, true)) {
                        $unit += (float) ($value['price'] ?? 0);
                        $selected[] = [
                            'option_id' => $option->id,
                            'option_name' => $option->name,
                            'value_id' => $value['id'],
                            'value_name' => $value['name'],
                            'price' => (float) ($value['price'] ?? 0),
                        ];
                    }
                }
            }

            $priced[] = [
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'qty' => $qty,
                'price' => round($unit, 2),
                'options' => $selected,
                'subtotal' => round($unit * $qty, 2),
                'emoji' => $menu->emoji,
            ];
        }

        return $priced;
    }
}
