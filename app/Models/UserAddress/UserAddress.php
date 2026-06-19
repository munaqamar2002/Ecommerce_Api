<?php

namespace App\Models\UserAddress;

use App\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class UserAddress extends GeneralModel
{
    protected $table = 'user_addresses';

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'latitude',
        'longitude',
        'first_name',
        'last_name',
        'phone',
        'city',
        'address_type',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
