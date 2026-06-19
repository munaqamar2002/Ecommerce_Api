<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\Shared\Medium;
use HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface;
use HMsoft\Cms\Traits\General\FileManagerTrait;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;

class MediaRepository implements MediaRepositoryInterface
{

    use FileManagerTrait, HasTranslations;

    // public function store(Model $owner, array $data): Collection
    // {
    //     $mediaItems = $data['media'] ?? [];
    //     $mediaCollection = new Collection();

    //     // التحقق من وجود صورة افتراضية في الطلب
    //     $explicitDefaultItem = collect($mediaItems)->last(fn($item) => isset($item['is_default']) && $item['is_default'] == true);
    //     $hasExistingDefault = $owner->cmsMedia()->where('is_default', true)->exists();

    //     DB::transaction(function () use ($owner, $mediaItems, &$mediaCollection, $explicitDefaultItem, $hasExistingDefault) {
    //         if ($explicitDefaultItem) {
    //             $owner->cmsMedia()->update(['is_default' => false]);
    //         }

    //         $sortNumber = $owner->cmsMedia()->max('sort_number') ?? 0;

    //         foreach ($mediaItems as $index => $item) {
    //             $fileOrUrl = $item['file'];
    //             $fileDetails = [];

    //             if ($fileOrUrl instanceof UploadedFile) {
    //                 $ownerType = $owner->getMorphClass();
    //                 $ownerId = $owner->id;
    //                 $path = $this->upload("{$ownerType}/{$ownerId}/media/", $fileOrUrl);

    //                 $fileDetails = [
    //                     'file_path' => $path,
    //                     'file_name' => $fileOrUrl->getClientOriginalName(),
    //                     'file_size' => $fileOrUrl->getSize(),
    //                     'mime_type' => $fileOrUrl->getMimeType(),
    //                 ];
    //             } elseif (is_string($fileOrUrl)) {
    //                 $fileDetails = [
    //                     'file_path' => $fileOrUrl,
    //                     'mime_type' => 'link',
    //                     'file_name' => basename($fileOrUrl)
    //                 ];
    //             }

    //             // تحديد الحالة الافتراضية
    //             $isDefault = $explicitDefaultItem ? ($item === $explicitDefaultItem) : (!$hasExistingDefault && $index === 0);
    //             if ($isDefault) $hasExistingDefault = true;

    //             // إنشاء السجل مع التأكد من جلب media_type من المصفوفة
    //             $newMedia = $owner->cmsMedia()->create(array_merge($fileDetails, [
    //                 'is_default'  => $isDefault,
    //                 'sort_number' => ++$sortNumber,
    //                 'media_type'  => $item['media_type'] ?? 'gallery', // [تحديث] ضمان أخذ النوع من الطلب
    //             ]));

    //             // [تحديث] استدعاء syncTranslations بالشكل الصحيح المتوافق مع التريت
    //             if (isset($item['locales'])) {
    //                 // التريت HasTranslations معرف داخل موديل Medium
    //                 // لذا يمكننا استدعاء syncTranslations الموروثة
    //                 $newMedia->syncTranslations($newMedia, $item['locales']);
    //             }

    //             // parse to show 
    //             $mediaCollection->push($this->show($owner, $newMedia));
    //         }
    //     });

    //     return $mediaCollection;
    // }

    public function store(Model $owner, array $data): Collection
    {
        $mediaItems = $data['media'] ?? [];
        $mediaCollection = new Collection();

        // التحقق من وجود صورة افتراضية في الطلب
        $explicitDefaultItem = collect($mediaItems)->last(fn($item) => isset($item['is_default']) && $item['is_default'] == true);
        $hasExistingDefault = $owner->cmsMedia()->where('is_default', true)->exists();

        DB::transaction(function () use ($owner, $mediaItems, &$mediaCollection, $explicitDefaultItem, $hasExistingDefault) {
            if ($explicitDefaultItem) {
                $owner->cmsMedia()->update(['is_default' => false]);
            }

            $sortNumber = $owner->cmsMedia()->max('sort_number') ?? 0;

            foreach ($mediaItems as $index => $item) {
                $fileOrUrl = $item['file'];
                $fileDetails = [];
                $autoMediaType = 'gallery'; // قيمة افتراضية

                if ($fileOrUrl instanceof UploadedFile) {
                    $ownerType = $owner->getMorphClass();
                    $ownerId = $owner->id;
                    $path = $this->upload("{$ownerType}/{$ownerId}/media/", $fileOrUrl);
                    $mimeType = $fileOrUrl->getMimeType();

                    $fileDetails = [
                        'file_path' => $path,
                        'file_name' => $fileOrUrl->getClientOriginalName(),
                        'file_size' => $fileOrUrl->getSize(),
                        'mime_type' => $mimeType,
                    ];
                    // 🔥 استنتاج نوع الميديا (media_type) بناءً على MIME Type
                    if (str_starts_with($mimeType, 'image/')) {
                        $autoMediaType = 'image';
                    } elseif (str_starts_with($mimeType, 'video/')) {
                        $autoMediaType = 'video';
                    } elseif (str_starts_with($mimeType, 'audio/')) {
                        $autoMediaType = 'audio';
                    } else {
                        $autoMediaType = 'file'; // أي ملفات أخرى مثل pdf, docx, الخ
                    }
                } elseif (is_string($fileOrUrl)) {
                    $fileDetails = [
                        'file_path' => $fileOrUrl,
                        'mime_type' => 'link',
                        'file_name' => basename($fileOrUrl)
                    ];
                    // إذا كان الرابط النصي، فيمكنك اعتباره فيديو افتراضياً (مثل روابط يوتيوب) أو تركه كـ link
                    $autoMediaType = 'video';
                }

                // تحديد الحالة الافتراضية
                $isDefault = $explicitDefaultItem ? ($item === $explicitDefaultItem) : (!$hasExistingDefault && $index === 0);
                if ($isDefault) $hasExistingDefault = true;

                // إنشاء السجل مع التأكد من جلب media_type من المصفوفة
                $newMedia = $owner->cmsMedia()->create(array_merge($fileDetails, [
                    'is_default'  => $isDefault,
                    'sort_number' => ++$sortNumber,
                    'media_type'  => $item['media_type'] ?? $autoMediaType, // 🔥 استخدام النوع التلقائي هنا
                ]));

                // [تحديث] استدعاء syncTranslations بالشكل الصحيح المتوافق مع التريت
                if (isset($item['locales'])) {
                    // التريت HasTranslations معرف داخل موديل Medium
                    // لذا يمكننا استدعاء syncTranslations الموروثة
                    $newMedia->syncTranslations($newMedia, $item['locales']);
                }

                // parse to show 
                $mediaCollection->push($this->show($owner, $newMedia));
            }
        });

        return $mediaCollection;
    }

    /**
     * Show a media item
     * @param Model $owner
     * @param Medium $medium
     * @return Model
     */
    public function show(Model $owner, $medium): Model
    {
        $mediumId = is_object($medium) ? $medium->id : $medium;
        return $owner->cmsMedia()->findOrFail($mediumId)->load('translations');
    }

    /**
     * Update the media file data including translations and meta data
     *
     */
    public function update(Model $owner, Medium $medium, array $data): Medium
    {
        DB::transaction(function () use ($owner, $medium, $data) {
            // 1. Intelligence logic for switching the default image
            if (!empty($data['is_default']) && !$medium->is_default) {
                // Reset the default for all images related to the same model
                $owner->cmsMedia()->where('id', '!=', $medium->id)->update(['is_default' => false]);
            }

            // 2. Update the main fields in the media table
            $medium->update($data);
            $this->syncTranslations($medium, $data['locales'] ?? null);

            // 3. Update the translations (meta data) if it was sent
            // The HasTranslations trait provides the syncTranslations method
            // if (isset($data['locales'])) {
            //     $medium->syncTranslations($medium, $data['locales']);
            // }
        });

        return $this->show($owner, $medium); // Reload the data with the updated translations
    }

    /**
     * Delete a media item
     * @param Model $owner
     * @param int $mediaId
     * @return void
     */
    public function delete(Model $owner, int $mediaId): void
    {
        DB::transaction(function () use ($owner, $mediaId) {
            // $mediumToDelete = $owner->media()->findOrFail($mediaId);
            $mediumsToDelete = $owner->cmsMedia()->where('id', $mediaId)->get();
            $mediumsToDeleteIds = $mediumsToDelete->pluck('id');
            $defaultMediumWillBeDeleted = $mediumsToDelete->where('is_default', true)->first();

            if ($defaultMediumWillBeDeleted) {
                $mediumsToDeleteWithoutDefault = $owner->cmsMedia()->whereNotIn('id', $mediumsToDeleteIds)->orderBy('sort_number', 'asc')->orderBy('id', 'asc')->first();
                if ($mediumsToDeleteWithoutDefault) {
                    $mediumsToDeleteWithoutDefault->update(['is_default' => true]);
                }
            }

            // if ($defaultMediumWillBeDeleted) {
            //     $nextDefaultCandidate = $owner->media()
            //         ->where('id', '!=', $defaultMediumWillBeDeleted->id)
            //         ->orderBy('sort_number', 'asc')
            //         ->orderBy('id', 'asc')
            //         ->first();

            //     if ($nextDefaultCandidate) {
            //         $nextDefaultCandidate->update(['is_default' => true]);
            //     }
            // }
            foreach ($mediumsToDelete as $mediumToDelete) {
                if ($mediumToDelete->mime_type !== 'link') {
                    $ownerType = $owner->getMorphClass();
                    $ownerId = $owner->id;
                    $this->deleteFile("{$ownerType}/{$ownerId}/media/{$mediumToDelete->file_path}");
                }
                $mediumToDelete->delete();
            }
        });
    }

    /**
     * Update all media for a model
     * @param Model $owner
     * @param array $mediaData
     * @return Collection
     */
    public function updateAll(Model $owner, array $mediaData): Collection
    {

        DB::transaction(function () use ($owner, $mediaData) {
            if (collect($mediaData)->where('is_default', true)->isNotEmpty()) {
                $owner->cmsMedia()->update(['is_default' => false]);
            }

            foreach ($mediaData as $itemData) {
                $medium = $owner->cmsMedia()->find($itemData['id']);
                if ($medium) {
                    $medium->update($itemData);
                    $this->syncTranslations($medium, $itemData['locales'] ?? null);
                }
            }
        });
        // return $owner->media()->orderBy('sort_number')->get();
        return $owner->cmsMedia()->with('translations')->get();
        // return $owner->cmsMedia()->get()->map(function ($item) use ($owner) {
        //     return $this->show($owner, $item);
        // });
    }


    public function setAsDefault(Model $model, int $mediaId, string $type = 'image'): void
    {
        DB::transaction(function () use ($model, $mediaId, $type) {
            $model->cmsMedia()->where('media_type', $type)->update(['is_default' => false]);

            $model->cmsMedia()->where('id', $mediaId)->update(['is_default' => true]);
        });
    }
}
