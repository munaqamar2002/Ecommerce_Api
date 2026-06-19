<?php

namespace App\Models;

use App\Models\UserAddress\UserAddress;
use HMsoft\Cms\Interfaces\AutoFilterable;
use HMsoft\Cms\Traits\General\IsAutoFilterable;
use HMsoft\Cms\Traits\Auth\HasCmsAuthentication;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use HMsoft\Cms\Traits\Attributes\HasAttributeValues;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Favorite;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use HMsoft\Cms\Models\Shared\Attribute as CustomAttribute;


class User extends Authenticatable implements AutoFilterable
{
    use HasApiTokens, HasCmsAuthentication, HasCmsMedia;
    use HasAttributeValues, IsAutoFilterable;

    protected $table = "users";

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected array $cmsMediaFields = ['image'];


    protected function casts(): array
    {
        return [
            'is_blacklist' => 'boolean',
        ];
    }

    public function getMorphClass()
    {
        return 'users';
    }

    public function userCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'user_category_id')->where('type', 'users');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'price_category_id')->where('type', 'price');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function getCmsAuthColumns(): array
    {
        return [
            'two_fa_enabled'    => 'two_fa_enabled',
            'two_fa_type'       => 'two_fa_type',
            'two_fa_secret'     => 'two_fa_secret',
            'two_fa_email_code' => 'two_fa_email_code',
            'two_fa_expires_at' => 'two_fa_expires_at',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(FcmToken::class);
    }

    public function notifications(): BelongsToMany
    {
        return $this->belongsToMany(Notification::class, 'user_notification')
            ->withPivot('is_read')
            ->withTimestamps();
    }

    protected function getRelationshipsExtra(): array
    {
        return [
            'userCategory' => ['userCategory', 'userCategory.translations'],
            'priceCategory' => ['priceCategory', 'priceCategory.translations'],
        ];
    }

    protected function getFieldSelectionMapExtra(): array
    {
        return [
            'user_category' => 'userCategory',
            'price_category' => 'priceCategory',
        ];
    }

    protected function getFilterableExtra(): array
    {
        return ['user_category_id'];
    }
}
