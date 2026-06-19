<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\Legal\Legal;
use HMsoft\Cms\Repositories\Contracts\LegalRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesMultipleMedia;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class LegalRepository implements LegalRepositoryInterface
{
    use HandlesSingleMedia, HandlesMultipleMedia, HasTranslations;

    public function __construct(private readonly Legal $model) {}

    public function update(Legal $model, array $data): Legal
    {
        return DB::transaction(function () use ($model, $data) {
            $model->update(Arr::except($data, ['locales', 'type']));

            if (array_key_exists('image', $data) || !empty($data['delete_image'])) {
                $this->syncSingleImage(
                    model: $model,
                    file: $data['image'] ?? null,
                    field: 'image',
                    shouldDelete: $data['delete_image'] ?? false,
                    folder: 'legals'
                );
            }

            $this->syncTranslations($model, $data['locales'] ?? null);

            if (isset($data['gallery'])) {
                $this->syncMultipleMedia($model, $data['gallery'], 'gallery');
            }

            return $this->show($model->refresh());
        });
    }

    public function show(Legal $model): Legal
    {
        return $model->load('translations');
    }
}
