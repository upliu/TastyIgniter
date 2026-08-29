<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuOption extends Model
{
    protected $table = 'wechat_menu_options';

    protected $fillable = ['menu_id', 'name', 'display_type', 'is_required', 'values'];

    protected $casts = [
        'is_required' => 'boolean',
        'values' => 'array',
    ];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_type' => $this->display_type,
            'is_required' => $this->is_required,
            'values' => $this->values,
        ];
    }
}
