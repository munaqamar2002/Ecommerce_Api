<?php

namespace HMsoft\Cms\Traits\Media;

use HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

trait HandlesMultipleMedia
{
    protected function syncMultipleMedia(
        Model $model,
        array $files = [],          
        string $field = 'gallery',  
        array $deletedIds = [],
        ?string $folder = null
    ): void {
        $mediaRepository = app(MediaRepositoryInterface::class);
        $folder = $folder ?? $model->getTable();

        if (!empty($deletedIds)) {
            foreach ($deletedIds as $id) {
                $mediaRepository->delete($model, $id);
            }
        }

        if (!empty($files)) {
            $mediaData = [];
            foreach ($files as $file) {
                $mediaData[] = [
                    'file' => $file,
                    'media_type' => $field,
                    'is_default' => false
                ];
            }
            $mediaRepository->store($model, ['media' => $mediaData, 'folder' => $folder]);
        }
    }
}