<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    protected $table = 'wechat_addresses';

    protected $fillable = [
        'wechat_customer_id', 'contact_name', 'telephone', 'address',
        'latitude', 'longitude', 'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(WechatCustomer::class, 'wechat_customer_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'contact_name' => $this->contact_name,
            'telephone' => $this->telephone,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_default' => $this->is_default,
        ];
    }
}
