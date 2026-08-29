<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $table = 'wechat_order_items';

    protected $fillable = ['order_id', 'menu_id', 'name', 'qty', 'price', 'options', 'subtotal'];

    protected $casts = [
        'price' => 'float',
        'subtotal' => 'float',
        'options' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function toApiArray(): array
    {
        return [
            'menu_id' => $this->menu_id,
            'name' => $this->name,
            'qty' => $this->qty,
            'price' => (float) $this->price,
            'options' => $this->options ?? [],
            'subtotal' => (float) $this->subtotal,
        ];
    }
}
