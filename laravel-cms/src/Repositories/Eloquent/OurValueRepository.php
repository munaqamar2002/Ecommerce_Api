<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\OurValue\OurValue;
use HMsoft\Cms\Repositories\Contracts\OurValueRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class OurValueRepository  implements OurValueRepositoryInterface
{
    use HandlesSingleMedia, HasTranslations;

    private string $folder = 'our_values';

    public function __construct(
        private readonly OurValue $model,
    ) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $model = $this->model->create(Arr::except($data, ['locales', 'image']));
            $this->syncTranslations($model, $data['locales'] ?? null);
            $this->syncSingleImage($model, $data['image'] ?? null, 'image', false, $this->folder, $model->cmsMediaSet);
            return $this->show($model->refresh());
        });
    }

    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {
            $model->update($data);
            $this->syncTranslations($model, $data['locales'] ?? []);

            if (array_key_exists('image', $data) || !empty($data['delete_image'])) {
                $this->syncSingleImage(
                    $model,
                    $data['image'] ?? null,
                    'image',
                    $data['delete_image'] ?? false,
                    'our_values'
                );
            }
            return $model->fresh();
        });
    }

    public function show(Model $model): Model
    {
        return $model->load(['translations']);
    }

    public function delete(Model $model): bool
    {
        $model->delete();
        return true;
    }

    public function destroy(Model $model): bool
    {
        $model->forceDelete();
        return true;
    }
}
