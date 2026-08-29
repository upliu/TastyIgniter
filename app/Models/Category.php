<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'wechat_categories';

    protected $fillable = ['name', 'slug', 'priority', 'status'];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function menus(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'category_id');
    }
}
