<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DineinSession extends Model
{
    protected $table = 'wechat_dinein_sessions';

    protected $fillable = [
        'location_id', 'table_id', 'wechat_customer_id', 'guest_count', 'status',
    ];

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
            'location_id' => $this->location_id,
            'table_id' => $this->table_id,
            'guest_count' => $this->guest_count,
            'status' => $this->status,
        ];
    }
}
