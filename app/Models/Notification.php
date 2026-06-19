<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use HMsoft\Cms\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Enums\{NotificationTypeEnum, ResourceTypeEnum};
use Illuminate\Database\Eloquent\Casts\Attribute;

class Notification extends GeneralModel
{

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'extra_data' => 'object', // Casts JSON to PHP object
            'read_at' => 'datetime',
            'type' => NotificationTypeEnum::class,
            'resource_type' => ResourceTypeEnum::class,
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_notification')
            ->withPivot('is_read')
            ->withTimestamps();
    }

    public function resource(): MorphTo
    {
        return $this->morphTo();
    }


    /**
     *  An accessor to get the read status for the CURRENTLY authenticated user.
     */
    protected function isRead(): Attribute
    {
        return Attribute::make(
            get: function () {
                // This check is important. The attribute should not be used
                // if the necessary relationship data isn't loaded.
                if (! $this->relationLoaded('users')) {
                    return null;
                }

                // Because the controller loads ONLY the current user's pivot data,
                // we can safely grab the first (and only) user in the collection.
                $userWithPivot = $this->users->first();

                // If a user record was found in the relationship, access its pivot data.
                // Otherwise, default to false.
                return $userWithPivot ? (bool) $userWithPivot->pivot->is_read : false;
            }
        );
    }
}
