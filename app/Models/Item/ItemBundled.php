<?php

namespace App\Models\Item;

use Illuminate\Database\Eloquent\Builder;

class ItemBundled extends Item
{
    protected $table = 'items';

    protected $attributes = [
        'type' => 'bundled',
    ];

    protected static function booted()
    {
        static::addGlobalScope('bundled_only', function (Builder $builder) {
            $builder->where('type', 'bundled');
        });
    }
}
