<?php

namespace HMsoft\Cms\Traits\Media;

use HMsoft\Cms\Facades\CMSMedia;
use HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait HandlesSingleMedia
{
    protected function syncSingleImage(
        Model $model,
        $file = null,
        string $field = 'image',
        bool $shouldDelete = false,
        ?string $folder = null,
        ?string $sizeSet  = null,
        ?string $disk = null
    ): void {
        $folder = $folder ?? $model->getTable();

        if ($shouldDelete) {
            $this->processMediaDeletion($model, $field);
            if (!$file) return;
        }

        if ($file) {
            if (Schema::hasColumn($model->getTable(), $field)) {
                if ($model->{$field}) CMSMedia::deleteFile($model->{$field});
                $path = is_string($file) ? $file : CMSMedia::upload(
                    file: $file,
                    directory: $folder,
                    disk: $disk,
                    sizeSet: $sizeSet
                );
                $model->update([$field => $path]);
            } else {
                $mediaRepository = app(MediaRepositoryInterface::class);
                $model->cmsMedia()->where('media_type', $field)->delete();
                $mediaRepository->store($model, [
                    'media' => [['file' => $file, 'is_default' => true, 'media_type' => $field]],
                    'folder' => $folder
                ]);
            }
        }
    }

    private function processMediaDeletion($model, $field)
    {
        if (isset($model->{$field})) {
            CMSMedia::deleteFile($model->{$field});
            if (Schema::hasColumn($model->getTable(), $field)) {
                $model->update([$field => null]);
            } else {
                $model->cmsMedia()->where('media_type', $field)->delete();
            }
        }
    }
}
