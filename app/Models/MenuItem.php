<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $table = 'wechat_menus';

    protected $fillable = [
        'category_id', 'name', 'description', 'price', 'image', 'emoji',
        'status', 'has_options', 'priority', 'stock_qty',
    ];

    protected $casts = [
        'price' => 'float',
        'status' => 'boolean',
        'has_options' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'menu_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'image' => $this->image,
            'emoji' => $this->emoji,
            'has_options' => $this->has_options,
            'stock_qty' => $this->stock_qty,
            'sold_out' => $this->stock_qty !== null && $this->stock_qty <= 0,
            'options' => $this->relationLoaded('options')
                ? $this->options->map->toApiArray()->values()->all()
                : [],
        ];
    }
}
