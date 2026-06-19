<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\Shared\Feature;
use HMsoft\Cms\Repositories\Contracts\FeatureRepositoryInterface;
use HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class FeatureRepository implements FeatureRepositoryInterface
{
    use HandlesSingleMedia, HasTranslations;

    public function __construct(private readonly Feature $model, private MediaRepositoryInterface $mediaRepository) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $ownerTypeAlias = $data['owner_type'] ?? null;
            $ownerId = $data['owner_id'] ?? null;

            if ($ownerTypeAlias) {
                $data['owner_type'] = Relation::getMorphedModel($ownerTypeAlias) ?? $ownerTypeAlias;
                $data['owner_id'] = $ownerId;
            }

            $feature = $this->model->create(Arr::except($data, [
                'locales',
                'image',
                'delete_image',
            ]));

            if (isset($data['locales'])) {
                $this->syncTranslations($feature, $data['locales']);
            }

            if (isset($data['image']) || !empty($data['delete_image'])) {
                $this->syncSingleImage(
                    model: $feature,
                    file: $data['image'] ?? null,
                    field: 'image',
                    shouldDelete: (bool)($data['delete_image'] ?? false),
                    folder: 'features'
                );
            }

            return $this->show($feature->fresh());
        });
    }

    /**
     * تحديث ميزة موجودة
     */
    public function update(Model $feature, array $data): Model
    {
        return DB::transaction(function () use ($feature, $data) {

            $feature->update(Arr::except($data, [
                'locales',
                'image',
                'delete_image',
                'owner_type',
                'owner_id'
            ]));

            if (isset($data['locales'])) {
                $this->syncTranslations($feature, $data['locales']);
            }

            if (array_key_exists('image', $data) || !empty($data['delete_image'])) {
                $this->syncSingleImage(
                    model: $feature,
                    file: $data['image'] ?? null,
                    field: 'image',
                    shouldDelete: (bool)($data['delete_image'] ?? false),
                    folder: 'features'
                );
            }

            return $this->show($feature->fresh());
        });
    }

    /**
     */
    public function show(Model $model): Model
    {
        return $model->load(['translations', 'cmsMedia']);
    }

    /**
     */
    public function delete(Model $model): bool
    {
        return DB::transaction(function () use ($model) {
            return $model->delete();
        });
    }
}
