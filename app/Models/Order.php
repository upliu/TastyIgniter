<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'wechat_orders';

    protected $fillable = [
        'order_number', 'wechat_customer_id', 'location_id', 'order_type',
        'table_id', 'dinein_session_id', 'guest_count', 'address_id',
        'address_snapshot', 'telephone', 'pickup_at', 'comment',
        'items_total', 'delivery_fee', 'points_used', 'points_discount',
        'payable', 'points_earned', 'status', 'payment', 'processed', 'payment_ref',
    ];

    protected $casts = [
        'items_total' => 'float',
        'delivery_fee' => 'float',
        'points_discount' => 'float',
        'payable' => 'float',
        'processed' => 'boolean',
        'pickup_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(WechatCustomer::class, 'wechat_customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'table_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'order_type' => $this->order_type,
            'status' => $this->status,
            'processed' => $this->processed,
            'location' => $this->relationLoaded('location') ? $this->location?->toApiArray() : null,
            'table_id' => $this->table_id,
            'table_name' => $this->relationLoaded('diningTable') ? $this->diningTable?->name : null,
            'guest_count' => $this->guest_count,
            'address_snapshot' => $this->address_snapshot,
            'telephone' => $this->telephone,
            'pickup_at' => $this->pickup_at?->format('Y-m-d H:i'),
            'comment' => $this->comment,
            'items_total' => (float) $this->items_total,
            'delivery_fee' => (float) $this->delivery_fee,
            'points_used' => $this->points_used,
            'points_discount' => (float) $this->points_discount,
            'payable' => (float) $this->payable,
            'points_earned' => $this->points_earned,
            'items' => $this->relationLoaded('items')
                ? $this->items->map->toApiArray()->values()->all()
                : [],
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
