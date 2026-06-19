<?php

namespace HMsoft\Cms\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class MediaService
{
    /**
     * رفع ملف ومعالجته (تحويل لـ WebP وتوليد نسخ متعددة إذا كان صورة).
     */
    public function upload(UploadedFile $file, string $directory, ?string $disk = null, ?string $sizeSet = null): string
    {
        $disk = $disk ?? config('cms.media.default_disk', 'public');
        $directory = trim($directory, '/');

        $extension = $file->getClientOriginalExtension() ?: $file->extension();

        // 1. فحص نوع الملف: إذا لم يكن صورة، يتم رفعه مباشرة
        if (!str_starts_with($file->getMimeType(), 'image/')) {
            return $file->store($directory, $disk);
        }

        if (strtolower($extension) === 'svg') {
            $path = $file->store($directory, $disk);
            return $path;
        }

        // 2. معالجة الصورة الأصلية (قراءة وتحويل لـ WebP)
        $image = Image::read($file);
        $filename = pathinfo($file->hashName(), PATHINFO_FILENAME);
        $extension = 'webp';
        $mainPath = "{$directory}/{$filename}.{$extension}";

        // حفظ النسخة الأصلية بجودة محسنة
        Storage::disk($disk)->put(
            $mainPath,
            (string) $image->toWebp(quality: 80)
        );

        // 3. توليد النسخ الإضافية بناءً على "طقم الأحجام" (Size Set)
        $sets = config('cms.media.image_sets', []);
        if ($sizeSet && isset($sets[$sizeSet])) {
            foreach ($sets[$sizeSet] as $suffix => $dimensions) {
                $resizedImage = clone $image;

                // تغيير الدقة (Scale) مع الحفاظ على التناسب
                $resizedImage->scale(
                    width: $dimensions['width'] ?? null,
                    height: $dimensions['height'] ?? null
                );

                $suffixedPath = "{$directory}/{$filename}_{$suffix}.{$extension}";
                Storage::disk($disk)->put(
                    $suffixedPath,
                    (string) $resizedImage->toWebp(quality: 80)
                );
            }
        }

        return $mainPath;
    }

    /**
     * جلب الرابط الكامل للميديا (الفعلي أو البديل)
     */
    public function getUrl(Model $model, string $field): string
    {
        $actualUrl = $this->resolveActualUrl($model, $field);
        return $actualUrl ?? $this->getPlaceholder($model, $field);
    }

    /**
     * حذف ملف فيزيائياً من القرص
     */
    public function deleteFile(?string $path, ?string $disk = null): bool
    {
        if (!$path) return false;
        $disk = $disk ?? config('cms.media.default_disk', 'public');

        if (Storage::disk($disk)->exists($path)) {
            return Storage::disk($disk)->delete($path);
        }
        return false;
    }

    /**
     * حذف مجموعة ملفات (تحسين الأداء للحذف الجماعي).
     */
    public function deleteFiles(array $paths, ?string $disk = null): void
    {
        if (empty($paths)) return;

        $disk = $disk ?? config('cms.media.default_disk', 'public');
        $storage = Storage::disk($disk);

        foreach (array_unique(array_filter($paths)) as $path) {
            if ($storage->exists($path)) {
                $storage->delete($path);
            }
        }
    }

    public function resolveActualUrl(Model $model, string $field): ?string
    {
        $attributes = $model->getAttributes();
        if (isset($attributes[$field]) && !empty($attributes[$field])) {
            $value = $attributes[$field];
            if (filter_var($value, FILTER_VALIDATE_URL)) return $value;

            $disk = config('cms.media.default_disk', 'public');
            return Storage::disk($disk)->url($value);
        }

        // قم بتعطيل هذا الجزء إذا لم يكن لديك جدول media
        /*
        $media = $model->relationLoaded('cmsMedia')
            ? $model->cmsMedia->where('media_type', $field)->first()
            : $model->cmsMedia()->where('media_type', $field)->first();
    
        return $media?->file_url;
        */

        return null; // ارجع قيمة فارغة لكي يظهر الـ Placeholder تلقائياً
    }

    /**
     * جلب الصورة البديلة (Placeholder) بناءً على السياق
     */
    public function getPlaceholder(Model $model, string $field): string
    {
        $config = config('cms.media.placeholders');
        $modelKey = strtolower(class_basename($model));

        if (isset($config['fields'][$field])) return asset($config['fields'][$field]);
        if (isset($config['models'][$modelKey])) return asset($config['models'][$modelKey]);

        return asset($config['default'] ?? 'assets/images/placeholder.png');
    }
}
