<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $table = 'wechat_locations';

    protected $fillable = [
        'name', 'slug', 'telephone', 'address', 'latitude', 'longitude',
        'is_open', 'dinein_enabled', 'delivery_enabled', 'collection_enabled',
        'min_delivery_amount', 'delivery_fee', 'delivery_radius_km', 'collection_lead_minutes',
    ];

    protected $casts = [
        'is_open' => 'boolean',
        'dinein_enabled' => 'boolean',
        'delivery_enabled' => 'boolean',
        'collection_enabled' => 'boolean',
        'min_delivery_amount' => 'float',
        'delivery_fee' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function tables(): HasMany
    {
        return $this->hasMany(DiningTable::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'telephone' => $this->telephone,
            'address' => $this->address,
            'is_open' => $this->is_open,
            'dinein_enabled' => $this->dinein_enabled,
            'delivery_enabled' => $this->delivery_enabled,
            'collection_enabled' => $this->collection_enabled,
            'min_delivery_amount' => (float) $this->min_delivery_amount,
            'delivery_fee' => (float) $this->delivery_fee,
            'delivery_radius_km' => $this->delivery_radius_km,
            'collection_lead_minutes' => $this->collection_lead_minutes,
        ];
    }
}
