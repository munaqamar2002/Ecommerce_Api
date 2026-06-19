<?php

namespace HMsoft\Cms\Traits\Media;

use HMsoft\Cms\Facades\CMSMedia;
use HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait HandlesFeatureSyncing
{
    protected function syncFeatures(
        Model $model,
        $file = null,
        string $field = 'image',
        bool $shouldDelete = false,
        ?string $folder = null,
        ?string $sizeSet = null,
        ?string $disk = null
    ): void {
        $folder = $folder ?? $model->getTable();

        // 1. معالجة الحذف الصريح
        if ($shouldDelete) {
            $this->processMediaDeletion($model, $field);
            if (!$file) return;
        }

        if ($file) {
            // التحقق من وجود العمود برمجياً دون استعلام قاعدة بيانات (أداء أفضل)
            $isLocalColumn = array_key_exists($field, $model->getAttributes()) ||
                in_array($field, $model->getFillable()) ||
                Schema::hasColumn($model->getTable(), $field);

            if ($isLocalColumn) {
                $oldPath = $model->{$field};

                $path = is_string($file) ? $file : CMSMedia::upload(
                    file: $file,
                    directory: $folder,
                    disk: $disk,
                    sizeSet: $sizeSet
                );

                if ($model->update([$field => $path])) {
                    // حذف القديم فقط بعد نجاح التحديث
                    if ($oldPath && $oldPath !== $path) CMSMedia::deleteFile($oldPath);
                }
            } else {
                // إذا كان يستخدم نظام العلاقات (Polymorphic)
                $mediaRepository = app(MediaRepositoryInterface::class);

                // حذف السجل القديم (سيقوم الـ Observer أو الـ Repository بحذف الملف غالباً)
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
        $isLocalColumn = Schema::hasColumn($model->getTable(), $field);

        if ($isLocalColumn) {
            $oldPath = $model->{$field};
            if ($model->update([$field => null])) {
                CMSMedia::deleteFile($oldPath);
            }
        } else {
            // في نظام العلاقات، الديليت غالباً ما يتكفل بحذف الملف عبر الموديل
            $model->cmsMedia()->where('media_type', $field)->get()->each->delete();
        }
    }
}
