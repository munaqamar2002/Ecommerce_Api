<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

use HMsoft\Cms\Traits\{
    Attributes\HandlesAttributeSyncing,
    General\FileManagerTrait,
    Media\HandlesSingleMedia,
};

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserRepository implements UserRepositoryInterface
{
    // Include all relevant traits from your package
    use
        FileManagerTrait,
        HandlesAttributeSyncing,
        HandlesSingleMedia;

    // You will need to CREATE these new traits to handle syncing for your new relations
    // use HandlesVariationSyncing, HandlesAddonSyncing, HandlesItemJoinSyncing, HandlesItemRelationshipSyncing;

    public function __construct(private readonly User $model) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $userData = $this->extractUserData($data);
            if (isset($userData['password'])) {
                $userData['password'] = Hash::make($userData['password']);
            }

            /** @var User $user */
            $user = $this->model->create($userData);
            $this->syncAttributeValues($user, $data['attribute_values'] ?? null);
            $this->syncSingleImage($user, $data['image'] ?? null, 'image', false, 'users/images', $user->cmsMediaSet);
            return $this->show($user);
        });
    }

    public function update(Model $user, array $data): Model
    {
        return DB::transaction(function () use ($user, $data) {

            $userData = $this->extractUserData($data);
            if (isset($userData['password'])) {
                $userData['password'] = Hash::make($userData['password']);
            }
            /** @var User $user */
            $user->update($userData);
            $this->syncAttributeValues($user, $data['attribute_values'] ?? null);
            $this->syncSingleImage($user, $data['image'] ?? null, 'image', (bool)($data['delete_image'] ?? false), 'users/images', $user->cmsMediaSet);
            return $this->show($user->fresh());
        });
    }

    public function show(Model $model): Model
    {
        return $model->load([
            'attributeValues.attribute',
            'attributeValues.attribute.translations',
            'attributeValues.attribute.options',
            'attributeValues.attribute.options.translations',
            'attributeValues.selectedOptions.option',
            'attributeValues.selectedOptions.option.translations',
            'userCategory',
            'priceCategory'
        ]);
    }

    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    public function destroy(Model $model): bool
    {
        return $model->delete();
    }

    public function bulkDelete(array $ids): bool
    {
        return $this->model->whereIn('id', $ids)->delete();
    }


    protected function extractUserData(array $data): array
    {
        return collect($data)->only([
            'type',
            'status',
            'first_name',
            'last_name',
            'email',
            'mobile',
            'user_category_id',
            'price_category_id',
            'work',
            'password',
            'is_blacklist',
        ])->toArray();
    }

    /**
     * Sync the icon with the HandlesSingleMedia trait
     */
    public function syncImage(User $user, $file = null, bool $delete = false): User
    {
        $this->syncSingleImage(
            model: $user,
            file: $file,
            field: 'image',
            shouldDelete: $delete,
            folder: 'users/images'
        );

        return $user->fresh();
    }
}
